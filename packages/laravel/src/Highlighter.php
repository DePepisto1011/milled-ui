<?php

namespace Milled;

/**
 * Milled - Syntax-Hervorhebung für den Code-Block
 *
 * Was: Zerlegt Code je nach Sprache in Abschnitte mit einer Art (Kommentar, Zeichenkette, Schlüsselwort, Tag,
 *      Attribut, Zahl, Funktion, Variable). Der Code-Block macht daraus <span class="milled-code__ART">.
 * Warum: Die Einfärbung passiert auf dem Server, im Browser wird kein Skript zum Einfärben geladen. Es ist bewusst
 *        ein kleiner, regelbasierter Zerleger und kein vollständiger Parser: er trifft die üblichen Fälle der Dokumentation
 *        (Blade/HTML, CSS, JavaScript/TypeScript, PHP, JSON, Terminal) und lässt alles Unbekannte unverändert.
 *        Jede Sprache ist eine Liste von Regeln in fester Reihenfolge; an jeder Stelle gewinnt die erste passende Regel,
 *        und was früher im Text beginnt, geht vor (so bleiben Strings und Kommentare unangetastet).
 *        Ohne bekannte Sprache gilt die allgemeine Einfärbung: Kommentare, Strings und @-Regeln.
 */
class Highlighter
{
    /** Schreibweisen, die auf dieselbe Sprache zeigen. */
    protected const ALIASES = [
        'html' => 'markup', 'blade' => 'markup', 'xml' => 'markup', 'svg' => 'markup', 'vue' => 'markup',
        'css' => 'css', 'scss' => 'css',
        'js' => 'script', 'javascript' => 'script', 'mjs' => 'script', 'jsx' => 'script', 'ts' => 'script', 'typescript' => 'script', 'tsx' => 'script',
        'php' => 'php',
        'json' => 'json',
        'bash' => 'shell', 'sh' => 'shell', 'shell' => 'shell', 'zsh' => 'shell', 'terminal' => 'shell',
    ];

    protected const SCRIPT_KEYWORDS = 'abstract|as|async|await|break|case|catch|class|const|continue|default|delete|do|else|enum|export|extends|finally|for|from|function|if|implements|import|in|instanceof|interface|let|new|of|private|protected|public|readonly|return|static|super|switch|this|throw|try|type|typeof|var|void|while|with|yield';

    protected const PHP_KEYWORDS = 'abstract|and|array|as|break|case|catch|class|clone|const|continue|declare|default|do|echo|else|elseif|enum|extends|final|finally|fn|for|foreach|function|if|implements|include|include_once|instanceof|insteadof|interface|match|namespace|new|or|print|private|protected|public|readonly|require|require_once|return|static|switch|throw|trait|try|use|var|while|xor|yield';

    protected const SHELL_KEYWORDS = 'case|do|done|elif|else|esac|export|fi|for|function|if|local|return|source|then|while';

    /** @var array<string, string> Fertig zusammengesetzte Ausdrücke je Sprache */
    protected static array $compiled = [];

    /**
     * Zerlegt den Code in Abschnitte.
     *
     * @return list<array{0: ?string, 1: string}> Je Abschnitt die Art (null = normaler Text) und der Text
     */
    public static function segments(string $code, string $language = 'text'): array
    {
        $key = self::ALIASES[strtolower($language)] ?? 'generic';
        $rules = self::rules($key);
        $pattern = self::$compiled[$key] ??= '~'.implode('|', array_map(fn (array $rule) => '('.$rule[1].')', $rules)).'~sum';

        if (@preg_match_all($pattern, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL) === false) {
            return [[null, $code]];
        }

        $segments = [];
        $offset = 0;

        foreach ($matches as $match) {
            foreach ($rules as $index => [$type]) {
                if (($match[$index + 1][0] ?? null) === null) {
                    continue;
                }

                [$text, $position] = $match[$index + 1];

                if ($text === '') {
                    break;
                }

                if ($position > $offset) {
                    $segments[] = [null, substr($code, $offset, $position - $offset)];
                }

                $segments[] = [$type, $text];
                $offset = $position + strlen($text);

                break;
            }
        }

        if ($offset < strlen($code)) {
            $segments[] = [null, substr($code, $offset)];
        }

        return $segments;
    }

    /**
     * Regeln einer Sprache: Art und Ausdruck (ohne einfangende Gruppen), in der Reihenfolge, in der sie gelten.
     *
     * @return list<array{0: string, 1: string}>
     */
    protected static function rules(string $language): array
    {
        $blockComment = '/\*.*?\*/';
        $lineComment = '(?<![:\w])//[^\n]*';
        $double = '"(?:\\\\.|[^"\\\\\n])*"';
        $single = "'(?:\\\\.|[^'\\\\\n])*'";
        $number = '(?<![\w.$-])(?:0[xX][\da-fA-F]+|\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)(?![\w])';

        return match ($language) {
            'markup' => [
                ['comment', '<!--.*?-->|\{\{--.*?--\}\}'],
                ['variable', '\{\{.*?\}\}|\{!!.*?!!\}'],
                ['tag', '<!DOCTYPE[^>]*>|</?[A-Za-z][\w:.-]*|/?>'],
                ['string', '(?<==)(?:'.$double.'|'.$single.')'],
                ['attr', '(?<=[\s"\'])[:@#a-zA-Z_][\w:.@#\[\]-]*(?=\s*=)'],
                ['rule', '(?<![\w@.:/-])@[a-zA-Z]\w*(?![\w=:.\/-])'],
            ],
            'css' => [
                ['comment', $blockComment],
                ['string', $double.'|'.$single],
                ['rule', '@[a-zA-Z][\w-]*'],
                ['variable', '--[a-zA-Z][\w-]*'],
                ['attr', '(?<![\w-])-?[a-z][\w-]*(?=[ \t]*:[^{\n]*(?:;|\}|[^,{\s][ \t]*$))'],
                ['number', '#[0-9a-fA-F]{8}\b|#[0-9a-fA-F]{6}\b|#[0-9a-fA-F]{3,4}\b|(?<![\w#-])-?(?:\d+\.?\d*|\.\d+)(?:px|rem|em|%|vh|vw|vmin|vmax|ch|s|ms|deg|fr)?(?![\w])'],
                ['keyword', '!important'],
                ['function', '[a-zA-Z-]+(?=\()'],
                ['tag', '(?<![\w)\d])\.[a-zA-Z_][\w-]*'],
            ],
            'script' => [
                ['comment', $blockComment.'|'.$lineComment],
                ['string', $double.'|'.$single.'|`(?:\\\\.|[^`\\\\])*`'],
                ['keyword', '(?<![\w$.])(?:'.self::SCRIPT_KEYWORDS.')(?![\w$])'],
                ['number', '\b(?:true|false|null|undefined|NaN)\b|'.$number],
                ['tag', '(?<![\w$.])[A-Z][\w$]*'],
                ['function', '(?<![\w$])[A-Za-z_$][\w$]*(?=\s*\()'],
                ['attr', '(?<=\.)[A-Za-z_$][\w$]*'],
            ],
            'php' => [
                ['comment', $blockComment.'|'.$lineComment.'|#(?!\[)[^\n]*'],
                ['string', $double.'|'.$single],
                ['keyword', '<\?php|<\?=|\?>|(?<![\w$>:\\\\])(?i:'.self::PHP_KEYWORDS.')(?![\w])'],
                ['variable', '\$[A-Za-z_]\w*'],
                ['number', '\b(?i:true|false|null)\b|'.$number],
                ['tag', '(?<![\w$])[A-Z]\w*'],
                ['function', '(?<![\w$])[A-Za-z_]\w*(?=\s*\()'],
                ['attr', '(?<=->)[A-Za-z_]\w*|(?<=::)[A-Za-z_]\w*'],
            ],
            'json' => [
                ['attr', $double.'(?=\s*:)'],
                ['string', $double],
                ['keyword', '\b(?:true|false|null)\b'],
                ['number', '-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?'],
            ],
            'shell' => [
                ['comment', '(?<![\w$\\\\])#[^\n]*'],
                ['string', $double.'|'.$single],
                ['variable', '\$(?:\{[^}\n]*\}|[A-Za-z_]\w*|[@#?!*0-9])'],
                ['attr', '(?<=\s)--?[A-Za-z][\w-]*'],
                ['keyword', '(?<![\w-])(?:'.self::SHELL_KEYWORDS.')(?![\w-])'],
                ['function', '(?<=^|[|;&]|\$ )[ \t]*[A-Za-z_.\/][\w.\/-]*'],
            ],
            default => [
                ['comment', $blockComment.'|<!--.*?-->|\{\{--.*?--\}\}|'.$lineComment],
                ['string', $double.'|'.$single],
                ['rule', '@[a-zA-Z][\w-]*'],
            ],
        };
    }
}
