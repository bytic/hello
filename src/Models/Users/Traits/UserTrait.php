<?php

namespace ByTIC\Hello\Models\Users\Traits;

use ByTIC\Auth\Models\Users\Traits\AbstractUserTrait;
use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\Models\Clients\PersonalAccess\ClientsManager;
use ByTIC\Hello\Models\Traits\HasApiTokensTrait;
use ByTIC\Hello\Models\Users\Resolvers\UsersResolvers;
use ByTIC\Hello\Models\Users\UserMetadata;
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
        authenticate as authenticateTrait;
        doAuthentication as doAuthenticationTrait;
        recoverPassword as recoverPasswordTrait;
        register as registerTrait;
        sendPasswordMail as sendPasswordMailTrait;
    }
    use HasApiTokensTrait;
    use HasMetadata;
    use EntityTrait;

    /**
     * The new password, only while its e-mail is sent. It is not "new_password", which also has the one chosen at
     * registration: that one must not get in an e-mail.
     *
     * @var string|null
     */
    private $recoveredPassword = null;

    /**
     * The code in the link to confirm the e-mail address, only until it is sent. The database has its hash.
     *
     * @var string|null
     */
    private $emailValidationLinkCode = null;

    /**
     * An address that somebody else, such as Google, checked already.
     *
     * @var string|null
     */
    private $trustedEmail = null;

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
            'verify.url' => static fn ($user) => $user->getEmailValidationUrl(),
            'verify.hours' => static fn () => (string) ceil(EmailVerification::expires() / 3600),
            'verify.deadline' => static fn ($user) => EmailVerification::formatDeadline($user),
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

    /**
     * With the key "email_verification" in config/hello.php, the user also gets a link to confirm the address.
     *
     * @return $this
     */
    public function register()
    {
        $verify = EmailVerification::isEnabled() && !EmailVerification::isSameEmail($this->trustedEmail, $this->email);
        if ($verify) {
            EmailVerification::start($this);
        }
        $this->registerTrait();
        if ($verify) {
            EmailVerification::send($this);
        }

        return $this;
    }

    /**
     * @param array $incomingRequest
     * @return bool|null
     */
    public function authenticate($incomingRequest = [])
    {
        EmailVerification::takeRefusedUser();
        $authenticated = $this->authenticateTrait($incomingRequest);
        $refused = $authenticated ? null : EmailVerification::takeRefusedUser();
        if ($refused) {
            // The password is right, so the form can say why, and a trusted address needs no link
            $this->writeData($refused->toArray());
            $this->doAuthentication();
        }

        return $this->authenticated();
    }

    public function hasValidatedEmail(): bool
    {
        return UserMetadata::of($this)->isEmailValidated();
    }

    /**
     * For a message or a limit of the application, with the mode "reminder".
     */
    public function needsEmailValidation(): bool
    {
        return EmailVerification::isEnabled() && !$this->hasValidatedEmail();
    }

    /**
     * With the mode "required", the user cannot sign in before the address is confirmed. Users from before the verification
     * can, until their deadline.
     */
    public function isBlockedByEmailValidation(): bool
    {
        return EmailVerification::isRequired() && $this->getPrimaryKey()
            && !$this->hasValidatedEmail() && !EmailVerification::isInGrace($this);
    }

    /**
     * If this is the address of the user, there is nothing to confirm.
     *
     * @param string|null $email An address that was checked already, such as by Google
     */
    public function trustEmail(?string $email): void
    {
        $this->trustedEmail = $email;
    }

    /**
     * @internal
     */
    public function setEmailValidationLinkCode(string $code): void
    {
        $this->emailValidationLinkCode = $code;
    }

    /**
     * It is there only while the e-mail is sent, because the code is not stored.
     */
    public function getEmailValidationUrl(): string
    {
        return null === $this->emailValidationLinkCode
            ? ''
            : EmailVerification::url($this, $this->emailValidationLinkCode);
    }

    /**
     * It does nothing if the user still has to confirm the e-mail address. See isBlockedByEmailValidation().
     */
    public function doAuthentication()
    {
        if (EmailVerification::isSameEmail($this->trustedEmail, $this->email)) {
            if (!$this->hasValidatedEmail() || EmailVerification::startsGraceFor($this)) {
                EmailVerification::markValidated($this);
            }
        } elseif (EmailVerification::startsGraceFor($this)) {
            EmailVerification::startGrace($this);
        }
        if ($this->isBlockedByEmailValidation()) {
            return;
        }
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
