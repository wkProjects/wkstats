<?php

declare(strict_types=1);

namespace WkStats;

/**
 * The graphic embed (/graphic/<key>_<colour>.png): 250×100 PNG with the chat's counts on a coloured background
 * from resources/embed/. Unknown colours use "aqua"; an unknown chat gets the image with "Ungültiger Benutzer!".
 */
final class EmbedImage
{
    /** URL colour => [background image, text colour RGB, label on /codes], in the order /codes offers them */
    public const COLOURS = [
        'aqua' => ['aqua.gif', [255, 255, 255], 'Aqua'],
        'braun' => ['braun.gif', [255, 255, 255], 'Braun'],
        'hellblau' => ['blau-hell.gif', [255, 51, 0], 'Hellblau'],
        'blau' => ['blau.gif', [255, 153, 0], 'Blau'],
        'gelb' => ['gelb.gif', [0, 0, 0], 'Gelb'],
        'hellgrau' => ['grau-hell.gif', [136, 0, 0], 'Hellgrau'],
        'dunkelgrau' => ['grau-dunkel.gif', [255, 100, 0], 'Dunkelgrau'],
        'dunkelgruen' => ['gruen-dunkel.gif', [170, 170, 170], 'Dunkelgrün'],
        'gruen' => ['gruen.gif', [20, 20, 20], 'Grün'],
        'lila' => ['lila.gif', [210, 210, 210], 'Lila'],
        'oliv' => ['oliv.gif', [210, 210, 210], 'Oliv'],
        'orange' => ['orange.gif', [44, 44, 44], 'Orange'],
        'pink' => ['pink.gif', [22, 22, 22], 'Pink'],
        'rose' => ['rose.gif', [0, 0, 0], 'Rose'],
        'rot' => ['rot.gif', [180, 180, 180], 'Rot'],
        'weiss' => ['weiss.gif', [0, 0, 0], 'Weiss'],
        'schwarz' => ['schwarz.gif', [240, 0, 0], 'Schwarz'],
    ];
    private const DIR = __DIR__ . '/../resources/embed/';
    // GD resolves font paths itself, not via PHP's working directory, so this must be absolute
    private const FONT = self::DIR . 'DejaVuSansCondensed.ttf';
    private const FONT_SIZE = 9;

    /**
     * PNG data. $chat null means unknown chat.
     *
     * @param array{name: string, since: int, counts: array{total: array{all: int, regs: int}, today: array{all: int, regs: int}}}|null $chat
     */
    public static function render(?array $chat, string $colour): string
    {
        [$file, $rgb] = self::COLOURS[$colour] ?? self::COLOURS['aqua'];
        $im = imagecreatefromgif(self::DIR . $file);
        if ($im === false) {
            throw new \RuntimeException("Background $file missing");
        }
        $text = function (int $x, int $y, string $value) use ($im, $rgb): void {
            imagettftext($im, self::FONT_SIZE, 0, $x, $y, (int)imagecolorallocate($im, ...$rgb), self::FONT, $value);
        };

        if ($chat === null) {
            $text(8, 15, 'Ungültiger Benutzer!');
        } else {
            ['total' => $total, 'today' => $today] = $chat['counts'];
            $text(8, 15, 'Statistik für:');
            $text(8, 27, $chat['name']);
            $text(8, 39, date('d.m.Y', $chat['since']));
            $text(94, 15, 'Insgesamt');
            $text(94, 37, (string)$total['all']);
            $text(186, 15, 'Heute');
            $text(175, 37, (string)$today['all']);
            $text(118, 55, 'Davon registriert');
            $text(94, 74, (string)$total['regs']);
            $text(175, 74, (string)$today['regs']);
        }
        $text(164, 92, '© wkstats.de');

        ob_start();
        imagepng($im);
        return (string)ob_get_clean();
    }
}
