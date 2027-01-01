<?php

namespace ByTIC\Hello\Models\Users\Traits;

use ByTIC\Auth\Models\Users\Traits\AbstractUserTrait;
use ByTIC\Hello\Models\Clients\PersonalAccess\ClientsManager;
use ByTIC\Hello\Models\Traits\HasApiTokensTrait;
use ByTIC\Hello\Models\Users\Resolvers\UsersResolvers;
use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Passwords\PasswordRecovery;
use ByTIC\Hello\Passwords\ResetToken;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\Hello\Utility\ModelsHelper;
use League\OAuth2\Server\Entities\Traits\EntityTrait;

/**
 * Trait UserTrait
 * @package ByTIC\Hello\Models\Users\
 *
 * @property string $access_token
 * @property string $access_jwt
 */
trait UserTrait
{
    use AbstractUserTrait {
        doAuthentication as doAuthenticationTrait;
        recoverPassword as recoverPasswordTrait;
        sendPasswordMail as sendPasswordMailTrait;
    }
    use HasApiTokensTrait;
    use EntityTrait;

    /**
     * The new password, only while its e-mail is sent. It is not "new_password", which also has the one chosen at
     * registration: that one must not get in an e-mail.
     *
     * @var string|null
     */
    private $recoveredPassword = null;

    /**
     * What the texts of the e-mails can use. To add more in the application:
     *
     *     return ['user.phone' => static fn (self $user) => $user->phone] + self::helloMergeFields();
     *
     * @return array<string, callable>
     */
    public static function notificationMergeFields(): array
    {
        return self::helloMergeFields();
    }

    /**
     * @return array<string, callable>
     */
    final protected static function helloMergeFields(): array
    {
        return [
            'user.name' => static fn ($user) => trim((string) $user->getName()),
            'user.email' => static fn ($user) => $user->email,
            'user.password' => static fn ($user) => $user->recoveredPassword,
            'reset.url' => static fn ($user) => $user->getPasswordResetUrl(),
            'reset.minutes' => static fn () => (string) ceil(
                (int) ConfigHelper::get('password_recovery.expires', ResetToken::EXPIRES) / 60
            ),
            'site.name' => static fn () => config('app.name'),
            'site.url' => static fn () => config('app.url'),
        ];
    }

    public function getPasswordResetUrl(): string
    {
        return PasswordRecovery::url($this);
    }

    /**
     * With the method "link" in config/hello.php the password stays the same until the user chooses another one.
     */
    public function recoverPassword()
    {
        if (!PasswordRecovery::usesLink()) {
            $this->recoverPasswordTrait();

            return;
        }
        $user = $this->getManager()->findOneByEmail($this->email);
        $this->writeData($user->toArray());
        $this->sendPasswordMail();
    }

    /**
     * @return mixed
     */
    public function sendPasswordMail()
    {
        if (PasswordRecovery::usesLink()) {
            if (!UserNotifications::available()) {
                throw new \LogicException('Install bytic/notifier-builder 2.2 to send a link to choose a password.');
            }

            return UserNotifications::deliver($this, UserNotifications::RESET_PASSWORD);
        }

        // An application that has its own e-mail keeps it
        if (class_exists('User_Email_Recover') || !UserNotifications::available()) {
            return $this->sendPasswordMailTrait();
        }

        $this->recoveredPassword = $this->new_password;
        try {
            return UserNotifications::deliver($this, UserNotifications::RECOVER_PASSWORD);
        } finally {
            $this->recoveredPassword = null;
        }
    }

    /**
     * @return string
     */
    public function getIdentifier(): string
    {
        if (empty($this->identifier)) {
            $this->initIdentifier();
        }
        return $this->identifier;
    }

    public function doAuthentication()
    {
        $this->initAccessToken();
        $this->doAuthenticationTrait();
    }

    public function checkAccessToken()
    {
        if (empty($this->access_token)) {
            $this->initAccessToken();
        }
    }

    protected function initAccessToken()
    {
        $token = $this->token();
        $token->setPrivateKey(app('hello.keys.private'));
        $this->access_token = $token->getIdentifier();
        $this->access_jwt = method_exists($token, 'toString') ? $token->toString() : (string) $token;
    }

    protected function initIdentifier()
    {
        $this->setIdentifier(UsersResolvers::identifier($this));
    }

    /**
     * @return \ByTIC\Hello\Models\AccessTokens\Token|null
     */
    protected function generateToken()
    {
        $userTokens = ModelsHelper::accessTokens()->getValidUserTokens($this, ClientsManager::get());
        if (count($userTokens) < 1) {
            return $this->createToken($this->generateTokenName());
        }
        return $userTokens->current();
    }
}
