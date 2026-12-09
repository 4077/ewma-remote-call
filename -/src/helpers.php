<?php

function remote($envName)
{
    $remote = \ewma\remoteCall\Remote::getInstance($envName);

    if ($remote->isConfigured()) {
        return $remote;
    }
}
