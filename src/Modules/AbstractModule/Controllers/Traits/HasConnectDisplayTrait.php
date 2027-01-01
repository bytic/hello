<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\AbstractModule\Controllers\Traits;

use ByTIC\Hello\Connect\Display;
use Nip\Controllers\Traits\AbstractControllerTrait;

/**
 * For the login pages that are opened by sdk.js from another application.
 *
 * The `display` variable is kept in all their links, and at the end they go to the page that tells the application
 * that the user changed.
 */
trait HasConnectDisplayTrait
{
    use AbstractControllerTrait;

    protected function getConnectDisplay(): ?string
    {
        return Display::from($this->getAuthenticationValue(Display::PARAM));
    }

    protected function redirectToConnectDone(): void
    {
        $this->redirect(
            $this->Url()->assemble('frontend.connect.done', [Display::PARAM => $this->getConnectDisplay()])
        );
    }

    protected function prepareConnectPage(): void
    {
        $display = $this->getConnectDisplay();
        if ($display === null) {
            return;
        }

        $this->setLayout('connect');
        $this->getView()->set('connectDisplay', $display);
        if ($display === Display::MODAL) {
            $this->allowConnectFraming();
        }
    }

    /**
     * @param bool $anySite only for a page without anything about the user
     */
    protected function allowConnectFraming(bool $anySite = false): void
    {
        $request = request();
        $this->payload()->headers->set(
            'Content-Security-Policy',
            $anySite
                ? 'frame-ancestors *'
                : Display::framePolicy($request->getHttpHost(), $request->getHttp()->getRootDomain() ?: null)
        );
    }
}
