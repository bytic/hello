<?php

declare(strict_types=1);

namespace ByTIC\Hello\Oauth\External;

use ByTIC\Hello\Utility\ModelsHelper;
use Closure;
use DateInterval;
use Defuse\Crypto\Key;
use Laminas\Diactoros\Response;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** A single protected resource and required scope. Isolated from the internal personal-access server. */
final class Server
{
    /** @param Closure(string,array):?array $resolveClaims */
    public function __construct(
        private ClientMetadata $clients,
        private Authorizations $authorizations,
        private CryptKey $privateKey,
        private Key $encryptionKey,
        private string $issuer,
        private string $resource,
        private string $scope,
        private Closure $resolveClaims,
    ) {
    }

    public static function metadata(string $issuer, string $scope, string $prefix = '/oauth2'): array
    {
        return [
            'issuer' => $issuer,
            'authorization_endpoint' => $issuer . $prefix . '/auth',
            'token_endpoint' => $issuer . $prefix . '/token',
            'revocation_endpoint' => $issuer . $prefix . '/revoke',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'revocation_endpoint_auth_methods_supported' => ['none'],
            'client_id_metadata_document_supported' => true,
            'authorization_response_iss_parameter_supported' => true,
            'scopes_supported' => [$scope],
        ];
    }

    public function validate(ServerRequestInterface $request): AuthorizationRequestInterface
    {
        $params = $request->getQueryParams();
        $this->validateTarget($params);
        if (($params['response_type'] ?? null) !== 'code') {
            throw OAuthServerException::invalidRequest('response_type');
        }
        if (isset($params['state']) && !is_string($params['state'])) {
            throw OAuthServerException::invalidRequest('state');
        }
        $client = $this->clientId($params);
        if (!is_string($params['redirect_uri'] ?? null) || $params['redirect_uri'] === '') {
            throw OAuthServerException::invalidRequest('redirect_uri');
        }
        if (($params['code_challenge_method'] ?? null) !== 'S256'
            || !is_string($params['code_challenge'] ?? null)
            || !preg_match('/^[a-zA-Z0-9_-]{43}$/D', $params['code_challenge'])) {
            throw OAuthServerException::invalidRequest('code_challenge');
        }
        $auth = $this->league($this->repository($client))->validateAuthorizationRequest($request);
        if ($auth->getClient()->getIdentifier() !== $client
            || !in_array($params['redirect_uri'], (array) $auth->getClient()->getRedirectUri(), true)) {
            throw OAuthServerException::invalidClient($request);
        }
        return $auth;
    }

    public function complete(AuthorizationRequestInterface $auth, UserEntityInterface $user, ?array $context): ResponseInterface
    {
        $auth->setUser($user);
        $auth->setAuthorizationApproved($context !== null);
        return $this->authorizations->transaction(function () use ($auth, $user, $context) {
            $id = null;
            if ($context !== null) {
                if (($this->resolveClaims)($user->getIdentifier(), $context) === null) {
                    throw OAuthServerException::accessDenied();
                }
                $id = $this->authorizations->create($auth, $this->resource, $context);
            }
            $repo = $this->repository($auth->getClient()->getIdentifier(), $id);
            return $this->withIssuer($this->league($repo)->completeAuthorizationRequest($auth, new Response()));
        });
    }

    public function exchange(ServerRequestInterface $request): ResponseInterface
    {
        $params = (array) $request->getParsedBody();
        if ($request->hasHeader('Authorization')) {
            throw OAuthServerException::invalidClient($request);
        }
        $client = $this->clientId($params);
        $this->validateTarget($params, ($params['grant_type'] ?? '') === 'refresh_token');
        $repo = $this->repository($client);
        return $this->authorizations->transaction(function () use ($request, $repo) {
            try {
                $response = $this->league($repo)->respondToAccessTokenRequest($request, new Response());
            } catch (OAuthServerException $e) {
                if ($repo->wasReplayed()) {
                    // Commit family revocation even though the replay failed.
                    return $this->error($e);
                }
                throw $e;
            }
            $tokens = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
            $this->authorizations->indexTokens($repo->issuedId(), $tokens);
            return $response;
        });
    }

    public function revoke(ServerRequestInterface $request): ResponseInterface
    {
        $params = (array) $request->getParsedBody();
        if ($request->hasHeader('Authorization')) {
            throw OAuthServerException::invalidClient($request);
        }
        $client = $this->clientId($params);
        if (!$this->clients->getClientEntity($client)) {
            throw OAuthServerException::invalidClient($request);
        }
        if (!is_string($params['token'] ?? null) || $params['token'] === '') {
            throw OAuthServerException::invalidRequest('token');
        }
        $this->authorizations->revokeToken($client, $params['token']);
        return new Response();
    }

    public function error(OAuthServerException $e): ResponseInterface
    {
        return $this->withIssuer($e->generateHttpResponse(new Response()));
    }

    private function withIssuer(ResponseInterface $response): ResponseInterface
    {
        $url = $response->getHeaderLine('Location');
        return $url === '' ? $response : $response->withHeader(
            'Location', $url . (str_contains($url, '?') ? '&' : '?') . 'iss=' . rawurlencode($this->issuer)
        );
    }

    private function clientId(array $params): string
    {
        if (!is_string($params['client_id'] ?? null) || $params['client_id'] === '' || isset($params['client_secret'])
            || isset($params['client_assertion'])) {
            throw OAuthServerException::invalidRequest('client_id');
        }
        return $params['client_id'];
    }

    private function validateTarget(array $params, bool $refresh = false): void
    {
        if ((!$refresh || isset($params['resource'])) && ($params['resource'] ?? null) !== $this->resource) {
            throw OAuthServerException::invalidRequest('resource');
        }
        if (isset($params['scope']) && $params['scope'] !== $this->scope) {
            throw OAuthServerException::invalidScope($this->scope);
        }
    }

    private function repository(string $client, ?int $id = null): GrantRepository
    {
        return new GrantRepository(
            $this->authorizations, $this->issuer, $this->resource, $client, $this->resolveClaims, $id
        );
    }

    private function league(GrantRepository $repository): AuthorizationServer
    {
        $server = new AuthorizationServer(
            $this->clients, $repository, ModelsHelper::scopes(), $this->privateKey, $this->encryptionKey
        );
        $server->setDefaultScope($this->scope);
        $code = new AuthCodeGrant($repository, $repository, new DateInterval('PT5M'));
        foreach ([$code, new RefreshTokenGrant($repository)] as $grant) {
            $grant->setRefreshTokenTTL(new DateInterval('P30D'));
            $server->enableGrantType($grant, new DateInterval('PT5M'));
        }
        return $server;
    }
}
