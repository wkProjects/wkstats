<?php

namespace WkStats;

/**
 * The graphic embed (/graphic/<key>_<colour>.png): 250×100 PNG with the chat's counts on a coloured background
 * from resources/embed/. Unknown colours use "aqua"; an unknown chat gets the image with "Ungültiger Benutzer!".
 */
final class EmbedImage
{
    /** URL colour => [background image, text colour RGB] */
    public const COLOURS = [
        'aqua' => ['aqua.gif', [255, 255, 255]],
        'braun' => ['braun.gif', [255, 255, 255]],
        'hellblau' => ['blau-hell.gif', [255, 51, 0]],
        'blau' => ['blau.gif', [255, 153, 0]],
        'gelb' => ['gelb.gif', [0, 0, 0]],
        'dunkelgrau' => ['grau-dunkel.gif', [255, 100, 0]],
        'hellgrau' => ['grau-hell.gif', [136, 0, 0]],
        'gruen' => ['gruen.gif', [20, 20, 20]],
        'dunkelgruen' => ['gruen-dunkel.gif', [170, 170, 170]],
        'lila' => ['lila.gif', [210, 210, 210]],
        'oliv' => ['oliv.gif', [210, 210, 210]],
        'orange' => ['orange.gif', [44, 44, 44]],
        'pink' => ['pink.gif', [22, 22, 22]],
        'rose' => ['rose.gif', [0, 0, 0]],
        'rot' => ['rot.gif', [180, 180, 180]],
        'weiss' => ['weiss.gif', [0, 0, 0]],
        'schwarz' => ['schwarz.gif', [240, 0, 0]],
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
