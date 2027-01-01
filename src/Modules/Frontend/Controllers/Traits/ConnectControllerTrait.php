<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\Frontend\Controllers\Traits;

use ByTIC\Hello\Connect\Display;
use ByTIC\Hello\Utility\PathHelper;
use Nip\Controllers\Traits\AbstractControllerTrait;

/**
 * The login box that the other applications of the same root domain show in their pages. They add only the script of
 * sdk() and an empty element. The user is passed by the shared session.
 *
 * For a controller that already uses AbstractAuthenticationControllerTrait.
 */
trait ConnectControllerTrait
{
    use AbstractControllerTrait;

    /**
     * Opens the login or the registration in the modal
     */
    public function index()
    {
        $page = $this->getRequest()->query->get('mode') === 'register' ? 'register' : 'login';
        $this->redirect($this->Url()->assemble('frontend.' . $page, $this->getConnectVariables()));
    }

    /**
     * The box itself, shown in an iframe. In a page embedded in the site of somebody else it has only a button that opens
     * the page in a window, so any site can show it.
     */
    public function box()
    {
        $query = $this->getRequest()->query;
        $embedded = $query->get('embedded') === '1';
        $user = $this->_getUser();
        $this->setLayout('connect');
        $this->allowConnectFraming($embedded);
        $this->payload()->with([
            'connectUser' => !$embedded && $user->authenticated() ? $user : null,
            'connectEmbedded' => $embedded,
            'connectMessage' => $query->get('message') === '0'
                ? null
                : translator()->trans(
                    'hello-connect.messages.' . ($query->get('required') === '1' ? 'required' : 'optional')
                ),
            'connectVariables' => $this->getConnectVariables(),
        ]);
    }

    /**
     * The last page of the flow, which tells the application to reload
     */
    public function done()
    {
        $this->prepareConnectPage();
        $this->setLayout('connect');
        $this->payload()->with(['connectDisplay' => $this->getConnectDisplay()]);
    }

    /**
     * The script for the other applications. Sent directly, because the debug bar adds its HTML to all the responses.
     */
    public function sdk()
    {
        // The answer can be kept in a shared cache, so it must not have the session of a visitor
        header_remove('Set-Cookie');
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        readfile(PathHelper::basePath('/resources/connect/sdk.js'));
        exit;
    }

    /**
     * @return array the variables of the links opened in the modal
     */
    protected function getConnectVariables(): array
    {
        return [Display::PARAM => Display::MODAL];
    }

    /**
     * These pages are also for the users that are signed in
     */
    protected function checkIsAuthenticated()
    {
    }
}
