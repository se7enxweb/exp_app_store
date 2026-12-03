# Anzeigeregeln: welche Apps der App Store zeigt

Englisch: [../DISPLAY_RULES.md](../DISPLAY_RULES.md)

Der App Store liest seine Apps aus Quellen: Packagist.org, die Exponential-Registry (packages.exponential.earth), ein
privates Composer-Repository. Eine Quelle kann Pakete jeder Art enthalten. Welche davon ein Besucher sieht,
entscheiden die Anzeigeregeln in `appstore.ini [DisplayRules]`. Sie gelten gleich auf jeder Oberfläche, auf der diese
Erweiterung läuft: appstore.se7enx.com, appstore.exponential.earth und der App Store in der Administration jeder Site.

## Wofür die Regeln gelten

Jede Liste von Apps, die die Site noch nicht hat, läuft durch die Regeln, gleich aus welcher Quelle die Apps kommen:

- Entdecken (Empfohlen, Meistgeladen, die Regale der Kategorien), Kategorien, Downloads;
- die Suche. Solange die Regeln aktiv sind, durchsucht sie den Katalog des Stores nach den Regeln, und der Bereich
  „Ganz Packagist“ wird nicht angeboten;
- die Seite einer App. Eine App, die die Regeln ausblenden, hat keine Seite (404), außer die Site hat sie installiert;
- die kuratierten Einträge einer Store-Site (`[Curated]`). Ein Eintrag erscheint nur, wenn sein Paket die Regeln
  besteht.

Bibliothek und Updates zeigen, was die Site bereits installiert hat. Sie werden nie gefiltert. Sie zeigen den
offiziellen Status jeder App, und eine abgekündigte App ist mit „Abgekündigt, ersetzt durch …“ gekennzeichnet.

## Die drei Kennzeichnungen

Jedes Paket gibt seinen offiziellen Status an:

| Status | Bedeutung | In den Listen des Stores |
| --- | --- | --- |
| **Supported** (unterstützt) | von 7x oder der Exponential Foundation als Teil der Plattform gepflegt, für die aktuelle Release-Linie veröffentlicht | sichtbar |
| **Approved** (zugelassen) | geprüft und für den Store angenommen, gepflegt von seinem Autor | sichtbar |
| **Deprecated** (abgekündigt) | nicht mehr empfohlen; meist durch ein anderes Paket ersetzt | nie sichtbar; in Bibliothek und Updates gekennzeichnet |

Ein Paket gibt seinen Status in seinen Metadaten an. Nutzen Sie alle drei Stellen, damit der Status aus dem Paket,
aus Packagist und aus einer installierten Kopie lesbar ist:

- `composer.json`:
  ```json
  "extra": { "exponential": { "status": "supported" } }
  ```
  Ein abgekündigtes Paket ergänzt `"replaced-by": "vendor/name"`.
- `ezinfo.php`: `'Official status' => "Supported"` und für ein abgekündigtes Paket `'Replaced by' => "vendor/name"`.
- `extension.xml`: `<status>Supported</status>` in `<metadata>`.

Der App Store nimmt den ersten Status, den er findet:

1. `PackageStatus[<vendor/name>]`, die eigene Liste des Stores (sie geht vor, was ein Paket über sich selbst sagt);
2. die Metadaten des Pakets, wie die Quelle sie liefert (`extra.exponential.status`);
3. die auf dieser Site installierte Kopie (`ezinfo.php`, `extension.xml`, `composer.json`);
4. `ApprovedImpliesStatus` (Standard `approved`) für ein Paket auf `ApprovedPackages[]`, das keinen Status angibt.

## Die Regeln in ihrer Reihenfolge

Die erste Regel, die eine App ausblendet, wird als Grund genannt.

| # | Regel | Einstellungen | Blendet aus |
| --- | --- | --- | --- |
| 1 | exclude-package | `ExcludePackages[]` | genau diese Namen |
| 2 | default-installed | `DefaultInstalledPackages[]`, `HideKernelRequirements`, `KernelPackages[]`, `ExclusionMode`, `ComponentPatterns[]` | Pakete, die jede Installation schon hat |
| 3 | exclude-pattern | `ExcludePatterns[]` | Namen, die auf ein Glob-Muster oder einen regulären Ausdruck passen |
| 4 | exclude-type | `ExcludeTypes[]` | diese Composer-Typen |
| 5 | type | `AllowLegacyType` | jeden Typ außer `exponential-extension` (und `ezpublish-legacy-extension`, wenn `AllowLegacyType=enabled`) |
| 6 | status | `AllowedStatuses[]`, `PackageStatus[]`, `ReplacedBy[]`, `ApprovedImpliesStatus` | einen anderen Status als Supported oder Approved, oder gar keinen. Deprecated immer |
| 7 | approval | `RequireApproval`, `ApprovedPackages[]` | mit `RequireApproval=enabled` alles, was nicht auf der Freigabeliste steht |

`Enabled=disabled` schaltet alle Regeln ab. Der Store zeigt dann jede App seiner Quellen, wie vor 1.1.1.

### Die Freigabeliste

`RequireApproval=enabled` ist der Standard. Nur die Pakete auf `ApprovedPackages[]` werden gezeigt. Die Liste wird
vom Eigentümer geprüft. Ein Paket auf der Liste muss trotzdem die Regeln 1 bis 6 bestehen: Eine Freigabe macht eine
Bibliothek, ein abgekündigtes Paket oder ein Paket, das jede Site schon hat, nicht sichtbar.

### Standardmäßig installierte Pakete

Diese Pakete kommen mit jeder Installation, deshalb bietet der Store sie nicht an:

- `DefaultInstalledPackages[]`: wird pro Release-Linie gepflegt. Für Exponential 6.0 sind das die eigenen
  se7enxweb-Abhängigkeiten des Kernels (`require` der composer.json von `se7enxweb/exponential`, 48 Pakete);
- mit `HideKernelRequirements=enabled` (Standard) zusätzlich alles, was `composer.json` und `composer.lock` dieser
  Installation als Abhängigkeit eines der `KernelPackages[]` (`se7enxweb/exponential` und
  `se7enxweb/exponential-php-floor`) führen, und diese Pakete selbst. So werden die Pakete der PHP-Untergrenze
  erfasst, die die Installation tatsächlich nutzt.

`ExclusionMode` bestimmt, wie diese Liste mit der Freigabeliste zusammenwirkt:

- `separate` (Standard): eine eigene Regel vor der Freigabeliste. Ein standardmäßig installiertes Paket bleibt
  ausgeblendet, auch wenn `ApprovedPackages[]` es nennt, und auch bei `RequireApproval=disabled`.
- `combined`: die Liste wirkt nur über die Freigabeliste. Die wirksame Freigabeliste ist dann `ApprovedPackages[]`
  ohne die standardmäßig installierten Pakete. Bei `RequireApproval=disabled` blendet sie nichts aus.

Die php-floor-Pakete je PHP-Untergrenze (php-floor 1.3.16, 03.12.2026):

| php-floor-Linie | PHP | ergänzte se7enxweb-Pakete |
| --- | --- | --- |
| 1.0 | 7.4 | 8 (bccie, cjw_newsletter, expwt, ezodf, eztags, git_manager, syndication, twig) |
| 1.1 | 8.0 | 43 |
| 1.2 | 8.1 bis 8.3 | 42 |
| 1.3 | ab 8.4 | 42 |

Die Kernel-Dokumentation führt sie namentlich auf (`doc/ger-de/supported-extensions.md` im Kernel). Um die Listen
neu zu erzeugen, lesen Sie die composer.json des Kernels zusammen mit dem neuesten Release jeder php-floor-Linie auf
Packagist.

### Komponentenpakete (Zeta Components und expcomponents)

`ComponentPatterns[]` nennt die Komponentenbibliotheken: `zetacomponents/*`, `se7enxweb/ezc*` und
`se7enxweb/expcomponents*`. Ein standardmäßig installiertes Komponentenpaket ist in beiden Modi immer ausgeblendet.
Ein nicht standardmäßig installiertes wird wie jedes andere Paket behandelt. Es erscheint nur, wenn es Typ-, Status-
und Freigabeprüfung besteht, also nie als reine Bibliothek (Typ `library`).

### Ausschluss in großen Mengen

- `ExcludePatterns[]`: ein Glob-Muster (`*`, `?`, `[..]`) wie `zetacomponents/*`, oder ein regulärer Ausdruck zwischen
  zwei gleichen Begrenzern (`/../`, `#..#`, `~..~`, mit Flags) wie `#^se7enxweb/(ezc|expcomponents)#`. Geprüft wird
  `vendor/name`. Ein regulärer Ausdruck, der nicht kompiliert, passt nie, und das Panel „Anzeigeregeln“ führt ihn auf.
- `ExcludeTypes[]`: Composer-Typen, etwa `metapackage`.
- `ExcludePackages[]`: genaue Namen. Wird zuerst geprüft und geht damit allem vor, auch der Freigabeliste.

## Die Regeln in der Administration

App Store > Information > **Anzeigeregeln** (nur lesend) zeigt:

- wie viele Apps die Quellen enthalten, wie viele sichtbar und wie viele ausgeblendet sind;
- jede Regel mit ihren Einstellungen, dem geltenden Wert und der Zahl der Apps, die sie ausblendet (eine App, die
  mehrere Regeln ausblenden, zählt bei der ersten);
- eine Abfrage „Warum wird ein Paket gezeigt oder ausgeblendet?“. Mit `vendor/name` erhalten Sie die Entscheidung, den
  offiziellen Status und seine Herkunft und das Ergebnis jeder Regel in ihrer Reihenfolge. Die Adresse der Antwort ist
  `appstore/view/information/(vendor)/<vendor>/(package)/<name>`.

## Die sichere Voreinstellung von 1.1.1

Die offizielle Statusliste (welche Pakete Supported, Approved oder Deprecated sind) ist ein Entwurf, der auf die
Freigabe durch den Eigentümer wartet. Bis zur Freigabe wird die Erweiterung mit `RequireApproval=enabled` ausgeliefert,
und die „kleine feste Liste“ des Entwurfs ist die Freigabeliste. **Der Eigentümer muss diese Liste noch bestätigen.**

| Paket | Kennzeichnung |
| --- | --- |
| se7enxweb/sevenx_payment_stripe | Supported |
| se7enxweb/sevenx_paypal | Supported |
| se7enxweb/ezauthorize | Approved |
| se7enxweb/sevenx_valkey_cache | Supported |
| se7enxweb/sevenx_valkey | Supported |
| se7enxweb/ticketsystem | Supported |
| se7enxweb/ezpm | Supported |
| se7enxweb/adminaid | Approved |
| se7enxweb/bcurlaliaswithdash | Approved |
| se7enxweb/cjw-bootstrap5 | Supported |

Alle zehn sind vom Typ exponential-extension, werden vom Kernel nicht standardmäßig installiert und stehen auf keiner
Ausschlussliste. Bis jedes Paket seinen Status selbst angibt, trägt `PackageStatus[]` die Kennzeichnung. Die
Store-Infrastruktur (exp_app_store, exp_app_market, exp_package_registry) wird im Store nicht angeboten. Ein Paket, das
eine Installation über ihre eigene Kernel-composer.json verlangt, blendet `HideKernelRequirements` dort aus. Ändert der
Eigentümer die Liste, ersetzt die neue Liste `ApprovedPackages[]` (in der appstore.ini-Überschreibung der Site oder
des Siteaccess, oder im nächsten Release).

## Einstellungen

Alle stehen in `appstore.ini [DisplayRules]`. Die ausgelieferte Datei erklärt jede Einstellung an Ort und Stelle.

| Einstellung | Standard | |
| --- | --- | --- |
| `Enabled` | enabled | die Regeln überhaupt |
| `RequireApproval` | enabled | nur `ApprovedPackages[]` |
| `ApprovedPackages[]` | die zehn oben (Freigabe ausstehend) | die Freigabeliste |
| `AllowLegacyType` | disabled | `ezpublish-legacy-extension` durch die Typprüfung lassen |
| `AllowedStatuses[]` | supported, approved | deprecated ist nie erlaubt |
| `PackageStatus[<name>]` | die Kennzeichnungen der zehn, exp_app_store und exp_app_market | die eigene Statusliste des Stores |
| `ReplacedBy[<name>]` | - | was ein abgekündigtes Paket ersetzt |
| `ApprovedImpliesStatus` | approved | Status eines freigegebenen Pakets ohne eigene Angabe; leer: es muss einen angeben |
| `ExclusionMode` | separate | separate oder combined |
| `DefaultInstalledPackages[]` | die 48 se7enxweb-Abhängigkeiten des Kernels | pro Release-Linie |
| `HideKernelRequirements` | enabled | zusätzlich composer.json und composer.lock lesen |
| `KernelPackages[]` | se7enxweb/exponential, se7enxweb/exponential-php-floor | deren Abhängigkeiten zählen |
| `ComponentPatterns[]` | zetacomponents/\*, se7enxweb/ezc\*, se7enxweb/expcomponents\* | Komponentenbibliotheken |
| `ExcludePatterns[]` | - | Glob-Muster oder regulärer Ausdruck |
| `ExcludeTypes[]` | - | Composer-Typen |
| `ExcludePackages[]` | - | genaue Namen |

Um eine Einstellung nur für eine Store-Site zu ändern, überschreiben Sie sie in der `appstore.ini.append.php` dieses
Siteaccess. Leeren Sie danach den INI- und den Template-Cache.
