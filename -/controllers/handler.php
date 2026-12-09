<?php namespace ewma\remoteCall\controllers;

class Handler extends \Controller
{
    private $log;

    public function __create()
    {
        $this->log = \std\log('ewma/remote_call');
    }

    public function handle()
    {
        $requestSvc = $this->app->request;
        $requestXData = $requestSvc->request->get('data') ?: $requestSvc->query->get('data');

        $responseErrors = [];

        if (empty($requestXData)) {
            $responseErrors[] = 'empty request data';
        } else {
            if ($config = $this->app->getConfig('remote-call')) {
                if (ap($config, 'enabled')) {
                    $requestData = _xj64($requestXData);

                    $async = $requestData['async'] ?? false;

                    if ($requestData) {
                        $this->log->row('\231,197; <<< \;\39; ' . $requestData['caller_env'] . ($async ? ' \141;async\;' : ''));
                        $this->log->json($requestData['call']);
                    } else {
                        $responseErrors[] = 'decrypt error';
                    }
                } else {
                    $responseErrors[] = 'server with env=' . $this->_envName() . ' disabled';
                }
            } else {
                $responseErrors[] = 'server for env=' . $this->_envName() . ' not configured';
            }
        }

        $responseContent = null;

        if (empty($responseErrors)) {
            if ($callData = $requestData['call'] ?? false) {
                $call = appc()->_call($callData);

                $async = $requestData['async'] ?? false;

                if ($async) {
                    $responseContent = $call->async();
                } else {
                    $responseContent = $call->perform();
                }
            }
        }

        $responseData = [
            'errors'  => $responseErrors,
            'content' => $responseContent
        ];

        $responseXData = xj64_($responseData);

        $this->log->row('\231,197; >>> \;\39; ' . $requestData['caller_env']);
        $this->log->json($responseData);

        return $responseXData;
    }
}
