<?php

declare(strict_types=1);

/**
 * Erzeugt aus der Haupt-README einer Symcon-Library die zwei Beiträge für das Thema in der Symcon Community.
 *
 * Aufruf: php forum-post.php <Ordner der Library> <Zielordner> [beta] [Store-Name]
 * beta: setzt den Beta-Hinweis in die erste Zeile, nur solange es im Store noch nie eine Stable gab.
 * Store-Name: exakter Name im Module Store. Ohne Angabe gilt der Name aus dem Installationssatz der README
 * („Über den Module Store … das Modul/die Library `Name` …“), sonst der Name aus der library.json.
 * Ergebnis: <Zielordner>/forum_post.md (erster Beitrag) und <Zielordner>/forum_changelog.md (zweiter Beitrag).
 * Regeln dazu: forum-regeln.md
 */
if ($argc < 3) {
    fwrite(STDERR, "Aufruf: php forum-post.php <Ordner der Library> <Zielordner> [beta] [Store-Name]\n");
    exit(1);
}
$Library = json_decode(file_get_contents($argv[1] . '/library.json'), true);
$Repo = rtrim($Library['url'], '/');
$Readme = str_replace("\r\n", "\n", file_get_contents($argv[1] . '/README.md'));
$Options = array_slice($argv, 3);
$IsBeta = in_array('beta', $Options, true);

// Der Name im Store kann vom Library-Namen abweichen, die Store-Suche findet eine Beta nur mit dem exakten Namen
$Name = array_values(array_filter($Options, fn ($Option) => $Option !== '' && $Option !== 'beta'))[0] ?? '';
if ($Name === '' && preg_match('/^.*Module.Store.*?\b(?:Modul|Library) (?:[`\'"„]|\*\*)(.+?)(?:[`\'"“]|\*\*)/mu', strstr($Readme, "\n## 3. ") ?: '', $Match)) {
    $Name = $Match[1];
}
if ($Name === '') {
    $Name = $Library['name'];
    fwrite(STDERR, "Kein Store-Name in der README gefunden, verwende den Library-Namen „{$Name}“.\n");
}

/** Relative Links auf Modul-READMEs, Dateien und Anker zeigen im Forum auf GitHub. */
$Links = function (string $Text) use ($Repo): string
{
    $Text = preg_replace('/\]\((#[^)]+)\)/', '](' . $Repo . '/tree/master$1)', $Text);
    $Text = preg_replace_callback('/\]\((?!https?:)([^)#]+?)\/README\.md(#[^)]+)\)/', fn ($m) => '](' . $Repo . '/blob/master/' . str_replace(' ', '%20', $m[1]) . '/README.md' . $m[2] . ')', $Text);
    $Text = preg_replace_callback('/\]\((?!https?:)([^)#]+?)\/README\.md\)/', fn ($m) => '](' . $Repo . '/blob/master/' . str_replace(' ', '%20', $m[1]) . ')', $Text);
    return preg_replace_callback('/(?<!\!)\[([^\]]+)\]\((?!https?:)([^)#]+)\)/', fn ($m) => '[' . $m[1] . '](' . $Repo . '/blob/master/' . str_replace(' ', '%20', $m[2]) . ')', $Text);
};
$Trim = fn (string $Text): string => preg_replace('/ +$/m', '', $Text);

// Zweiter Beitrag: der Changelog
if (!preg_match('/^### 2\. Changelog\n\n(.*?)(?=^#{2,3} )/ms', $Readme, $Match)) {
    fwrite(STDERR, "Kein Abschnitt „### 2. Changelog“ gefunden.\n");
    exit(1);
}
$Boxes = ['WARNING' => ['orange', 'Warnung'], 'NOTE' => ['blue', 'Hinweis'], 'TIP' => ['green', 'Tipp'], 'IMPORTANT' => ['violet', 'Wichtig'], 'CAUTION' => ['red', 'Achtung']];
// Farbige Textstellen (<span style="color:…">) zeigt das Forum nur als [color=…] an
$Spans = fn (string $Text): string => preg_replace('/<span style="color: ?(\w+);?">(.*?)<\/span>/s', '[color=$1]$2[/color]', $Text);
// Hinter [!TIP] usw. dürfen Leerzeichen stehen (harter Umbruch)
$Colored = fn (string $Text): string => preg_replace_callback('/^> \[!(\w+)\] *\n((?:>.*\n?)+)/m', function ($m) use ($Boxes)
{
    [$Color, $Label] = $Boxes[$m[1]] ?? ['blue', $m[1]];
    return '[color=' . $Color . ']**' . $Label . "**[/color]\n\n" . trim(preg_replace('/^> ?/m', '', $m[2])) . "\n";
}, $Spans($Text));
file_put_contents($argv[2] . '/forum_changelog.md', "### **Changelog**\n\n" . trim($Trim($Links($Colored($Match[1])))) . "\n");

// Erster Beitrag: die README
$Post = str_replace($Match[1], "siehe nächster Beitrag.\n\n", $Readme);
$Post = str_replace(' <!-- omit in toc -->', '', $Post);
$Post = preg_replace('/^# Symcon-Library: /m', '# ', $Post);
$Post = $Colored($Post);
// Bilder als HTML (<img>, auch mehrere in einem <p>) in Markdown umwandeln, jedes in eine eigene Zeile
$Post = preg_replace_callback('/<img\b[^>]*>/i', function ($m)
{
    if (!preg_match('/\bsrc="([^"]+)"/i', $m[0], $Source)) {
        return $m[0];
    }
    preg_match('/\balt="([^"]*)"/i', $m[0], $Alt);
    return '![' . ($Alt[1] ?? '') . '](' . $Source[1] . ')';
}, $Post);
$Post = preg_replace_callback('/^<p\b[^>]*>\s*((?:!\[[^\]]*\]\([^)]+\)\s*)+)<\/p>/mi', fn ($m) => preg_replace('/\)\s+(?=!\[)/', ")\n", trim($m[1])), $Post);
// Bilder mit relativer Adresse (z. B. imgs/install.png) direkt von GitHub laden
$Post = preg_replace_callback('/!\[([^\]]*)\]\((?!https?:)([^)]+)\)/', fn ($m) => '![' . $m[1] . '](' . str_replace('github.com', 'raw.githubusercontent.com', $Repo) . '/master/' . str_replace(' ', '%20', $m[2]) . ')', $Post);
$Post = $Links($Post);
$Post = preg_replace('/^(#{1,4}) (.+?) *$/m', '$1 **$2**', $Post);
// Das Forum macht aus jedem Zeilenumbruch eine neue Zeile: Badges ohne harten Umbruch (zwei Leerzeichen) in eine Zeile setzen
$Post = preg_replace('/^(\[!\[.*\)) ?\n(?=\[!\[)/m', '$1 ', $Post);
$Post = str_replace(')[![', ') [![', $Post);
$Post = $Trim($Post);
if ($IsBeta) {
    $Post = '### **Beta-Version im Store unter `' . $Name . "` zu finden!**\n\n" . $Post;
}
file_put_contents($argv[2] . '/forum_post.md', $Post);
echo 'Titel: [Modul] ' . $Name . "\n" . strlen($Post) . " Zeichen im ersten Beitrag\n";
