<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\RegistrationForm;

final class RegistrationFormTest extends TestCase
{
    private const VALID = ['nickname' => 'neu', 'chatserver' => '3', 'chatname' => 'meinchat', 'passwort1' => 'geheim1234', 'passwort2' => 'geheim1234', 'agb' => 'ack'];

    public function testValid(): void
    {
        $form = RegistrationForm::fromPost(self::VALID + ['email' => ' neu@beispiel.online ']);
        $this->assertSame([], $form->errors);
        $this->assertSame(3, $form->server);
        $this->assertSame('meinchat', $form->chat);
        $this->assertSame('neu@beispiel.online', $form->email);
    }

    public function testChatAddress(): void
    {
        $this->assertSame('meinchat', (RegistrationForm::fromPost(['chatname' => 'https://server3.webkicks.de/meinchat/'] + self::VALID))->chat);
        $this->assertArrayHasKey('chatname', (RegistrationForm::fromPost(['chatname' => 'https://server1.webkicks.de/meinchat/'] + self::VALID))->errors);
    }

    public function testEmptyForm(): void
    {
        $form = RegistrationForm::fromPost([]);
        $this->assertSame(['nickname', 'chatname', 'passwort1', 'agb'], array_keys($form->errors));
        $this->assertSame(1, $form->server, 'first server preselected');
    }

    public function testUnknownServer(): void
    {
        $this->assertSame(1, (RegistrationForm::fromPost(['chatserver' => '9'] + self::VALID))->server);
        $this->assertSame(1, (RegistrationForm::fromPost(['chatserver' => ['2']] + self::VALID))->server);
    }
}
