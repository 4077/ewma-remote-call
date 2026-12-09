<?php namespace ewma\remoteCall\controllers;

class Main extends \Controller
{
    private $sourceEnvName;

    private $targetEnvName;

    private $sourceEnvConfig;

    private $targetEnvConfig;

    private $log;

    public function __create()
    {
        $this->log = \std\log('ewma/remote_call');

        if ($direction = $this->data('direction')) {
            if ($envs = $this->parseDirection($direction)) {
                [$this->sourceEnvName, $this->targetEnvName] = $envs;
            }
        } else {
            $this->sourceEnvName = trim((string)$this->data('source'));
            $this->targetEnvName = trim((string)$this->data('target'));
        }

        $errors = [];

        if (!$this->sourceEnvName) {
            $errors[] = 'source not defined';
        } else {
            $this->sourceEnvConfig = app()->getEnvConfig($this->sourceEnvName);
        }

        if (!$this->targetEnvName) {
            $errors[] = 'target not defined';
        } else {
            $this->targetEnvConfig = app()->getEnvConfig($this->targetEnvName);
        }

        if ($errors) {
            $errorLines = [];

            foreach ($errors as $n => $error) {
                $errorLines[] = ($n > 0 ? str_repeat(' ', 32) : '') . $error;
            }

            $this->log->row('\1;error:\; ' . implode("\n", $errorLines) . '\239;');

            $this->lock($error);
        }
    }

    private function parseDirection($direction)
    {
        $direction = preg_replace('/\s+/', ' ', $direction);

        $exploded = explode(' ', $direction);

        if (count($exploded) == 2) {
            return $exploded;
        }
    }

    public function call()
    {
        $remote = remote($this->targetEnvName);

        if ($remote) {
            $path = $this->data('path');
            $data = $this->data('data');

            return $remote->call($path, $data);
        }
    }

    public function asyncCall()
    {
        $remote = remote($this->targetEnvName);

        if ($remote) {
            $path = $this->data('path');
            $data = $this->data('data');

            return $remote->async($path, $data);
        }
    }
}
