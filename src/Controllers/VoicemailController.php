<?php namespace CloudComm\Controllers;

class VoicemailController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:voicemail');
        $this->render('voicemail/index');
    }
}
