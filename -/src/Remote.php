<?php namespace ewma\remoteCall;

// todo авторизация
//
// в рамках одного приложения текущим юзером, из под супер юзера любым
// при запросе к другому (когда будет) авторизация, запоминать токен

class Remote
{
    public static $instances = [];

    /**
     * @return \ewma\remoteCall\Remote
     */
    public static function getInstance($envName)
    {
        $envFullName = app()->getEnvFullName($envName);

        if (!isset(static::$instances[$envFullName])) {
            static::$instances[$envFullName] = new self($envName, $envFullName);
        }

        return static::$instances[$envFullName];
    }

    private $log;

    private $targetEnvName;

    private $targetEnvFullName;

    private $ssl;

    private $key;

    private $host;

    private $handlerUrl;

    private $configured;

    public function __construct($envName, $envFullName)
    {
        $this->log = \std\log('ewma/remote_call');

        if ($config = app()->getEnvConfig($envFullName, 'remote-call')) {
            $this->targetEnvName = $envName;
            $this->targetEnvFullName = $envFullName;

            $this->ssl = ap($config, 'ssl');
            $this->host = ap($config, 'host');

            $scheme = $this->ssl ? 'https' : 'http';

            $this->handlerUrl = $scheme . '://' . path($this->host, 'remote-call') . '/';

            $this->configured = true;
        }
    }

    public function getKey()
    {
        return $this->key;
    }

    public function isConfigured()
    {
        return $this->configured;
    }

    public function isCurrent()
    {
        return $this->targetEnvFullName === app()->getEnvFullName();
    }

    public function async($path, $data = [])
    {
        if ($this->isCurrent()) {
            appc()->async($path, $data);
        } else {
            return $this->performRemoteCall($path, $data, true);
        }
    }

    public function call($path, $data = [])
    {
        if ($this->isCurrent()) {
            return appc($path, $data);
        } else {
            return $this->performRemoteCall($path, $data);
        }
    }

    private function performRemoteCall($path, $data = [], $async = false)
    {
        $requestData = [
            'call'       => [$path, $data],
            'async'      => $async,
            'caller_env' => app()->getEnvFullName(),
        ];

        $requestXData = xj64_($requestData);

        $client = new \GuzzleHttp\Client(['verify' => false]); // не работает с самоподписными

        $response = $client->request('POST', $this->handlerUrl, [ // не резолвит локальные адреса. сделать через нгинкс вместо хостс
            'form_params' => [
                'data' => $requestXData,
            ],
            'cookies'     => $this->getCookies(),
        ]);

        $this->log->row('\87,30; >>> \;\39; ' . $this->targetEnvFullName . ($async ? ' \141;async\;' : ''));
        $this->log->json([$path, $data]);

        $responseBodyContents = $response->getBody()->getContents();

        $responseOutputs = _xj64($responseBodyContents);

        $this->log->row('\87,30; <<< \;\39; ' . $this->targetEnvFullName);
        $this->log->json($responseOutputs);

        if (!empty($responseOutputs['errors'])) {
            $this->log->row('\196,255; errors \; ' . implode('; ', $responseOutputs['errors']));
        } else {
            $responseContent = $responseOutputs['content'];

            return $responseContent;
        }
    }

    private function getCookies()
    {
        $cookiePrefix = app()->getConfig('cookies_prefix');
        $tokenCookieName = $cookiePrefix . 't';

        $cookies = [
            $tokenCookieName => 'c4ce271b2c269dbdb11a6658213ea81e' // todo
        ];

        $cookieJar = \GuzzleHttp\Cookie\CookieJar::fromArray($cookies, $this->host);

        return $cookieJar;
    }

    private $authToken;

    public function login($login, $password)
    {

    }
}
