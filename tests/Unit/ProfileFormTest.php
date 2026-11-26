<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\ProfileForm;

final class ProfileFormTest extends TestCase
{
    /** @param array<string, mixed> $post */
    private function form(array $post, int $style = 0): ProfileForm
    {
        return ProfileForm::fromPost($post, $style);
    }

    public function testEmptyFormKeepsPasswordAndChangesNothingElse(): void
    {
        $form = $this->form([]);
        $this->assertSame([], $form->errors);
        $this->assertNull($form->newPassword);
        $this->assertSame('', $form->email);
        $this->assertFalse($form->invisible);
        $this->assertFalse($form->reset);
        $this->assertFalse($form->delete);
    }

    public function testValidValues(): void
    {
        $form = $this->form([
            'email' => ' neu@beispiel.online ', 'newpass1' => 'langgenug1', 'newpass2' => 'langgenug1',
            'custom' => 'https://example.org/chat', 'title' => 'Mein <b>Chat</b>', 'cname' => 'Chatname', 'desc' => 'Text',
            'style' => '3', 'invisible' => '1',
        ]);
        $this->assertSame([], $form->errors);
        $this->assertSame('neu@beispiel.online', $form->email, 'long top-level domains are fine, spaces trimmed');
        $this->assertSame('langgenug1', $form->newPassword);
        $this->assertSame('Mein Chat', $form->title);
        $this->assertSame(3, $form->style);
        $this->assertTrue($form->invisible);
    }

    public function testErrorsPerField(): void
    {
        $form = $this->form([
            'email' => 'keine-adresse', 'newpass1' => 'kurz', 'newpass2' => 'kurz', 'custom' => 'javascript:alert(1)',
            'cname' => str_repeat('x', 13), 'desc' => str_repeat('ä', 501),
        ]);
        $this->assertSame(['email', 'newpass1', 'custom', 'cname', 'desc'], array_keys($form->errors));
        $this->assertSame('javascript:alert(1)', $form->page, 'shown again as entered');
        $this->assertStringContainsString('nicht identisch', $this->form(['newpass1' => 'langgenug1', 'newpass2' => 'langgenug2'])->errors['newpass1']);
        $this->assertStringContainsString('nicht identisch', $this->form(['newpass2' => 'langgenug1'])->errors['newpass1']);
    }

    public function testUnknownStyleKeepsCurrent(): void
    {
        $this->assertSame(2, $this->form(['style' => '99'], 2)->style);
        $this->assertSame(2, $this->form(['style' => '1x'], 2)->style);
        $this->assertSame(0, $this->form(['style' => '0'], 2)->style);
    }

    public function testThreeBoxesNeeded(): void
    {
        $this->assertTrue($this->form(['reset1' => '1', 'reset2' => '1', 'reset3' => '1'])->reset);
        $this->assertTrue($this->form(['del1' => '1', 'del2' => '1', 'del3' => '1'])->delete);

        $partly = $this->form(['reset1' => '1', 'del2' => '1', 'del3' => '1']);
        $this->assertFalse($partly->reset);
        $this->assertFalse($partly->delete);
        $this->assertSame(['reset', 'del'], array_keys($partly->errors));
    }

    public function testArraysInsteadOfStringsAreIgnored(): void
    {
        $this->assertSame('', $this->form(['email' => ['a@b.de']])->email);
    }
}
