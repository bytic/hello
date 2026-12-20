<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Modules\Frontend\Forms\Users;

use ByTIC\Hello\Modules\Frontend\Forms\Users\RegisterFormTrait;
use ByTIC\OmniCaptcha\Adapters\AdapterInterface;
use ByTIC\OmniCaptcha\CaptchaManager;
use ByTIC\OmniCaptcha\Forms\Elements\OmniCaptcha;
use ByTIC\OmniCaptcha\Response;
use Nip\Form\Form;
use PHPUnit\Framework\TestCase;

final class RegisterCaptchaTest extends TestCase
{
    public function testDisabledOrUnconfiguredCaptchaIsSkipped(): void
    {
        self::assertEmpty((new CaptchaRegistrationForm(new CaptchaManager()))->getElements());
        self::assertEmpty((new CaptchaRegistrationForm(new CaptchaManager([
            'enabled' => false,
            'providers' => ['recaptcha' => ['site_key' => 'key']],
        ])))->getElements());
    }

    public function testTurnstileRendersAndRejectsMissingOrMalformedTokens(): void
    {
        $form = new CaptchaRegistrationForm(new CaptchaManager([
            'provider' => 'turnstile',
            'providers' => ['turnstile' => ['site_key' => 'key']],
        ]));
        $form->setRendererType('bootstrap5');
        $element = $form->getElement(OmniCaptcha::NAME);
        $form->bindRequest([]);
        $element->validate();
        self::assertFalse($form->isValid());
        $form->bindRequest(['cf-turnstile-response' => ['invalid']]);
        $element->validate();
        self::assertFalse($form->isValid());
        $form->bindRequest(['cf-turnstile-response' => '<script>untrusted</script>']);
        $html = $element->renderElement();
        self::assertStringContainsString('cf-turnstile', $html);
        self::assertStringNotContainsString('untrusted', $html);
    }

    public function testSuccessfulVerification(): void
    {
        $adapter = $this->createMock(AdapterInterface::class);
        $adapter->method('getResponseField')->willReturn('g-recaptcha-response');
        $adapter->expects(self::once())->method('verify')->with('token')->willReturn(new Response(true));
        $form = new CaptchaRegistrationForm(new CaptchaManager([
            'providers' => ['recaptcha' => ['site_key' => 'key']],
        ], $adapter));
        $element = $form->getElement(OmniCaptcha::NAME);
        $form->bindRequest(['g-recaptcha-response' => 'token']);
        $element->validate();
        self::assertTrue($form->isValid());
    }
}

final class CaptchaRegistrationForm extends Form
{
    use RegisterFormTrait {
        getDataFromRequest as public bindRequest;
    }

    public function __construct(private readonly CaptchaManager $manager)
    {
        parent::__construct();
        $this->initRegisterFormRecapcha();
    }

    protected function getCaptchaManager(): CaptchaManager
    {
        return $this->manager;
    }
}
