// A gépen tárolt beállítások (elrendezések, MIDI, webhookok, hangeszközök, kapcsolatok …) mentése egy fájlba és
// visszatöltése, például új gépre költözéshez. A hangtár és az adás adatai az adatbázisban vannak, azok nem ide tartoznak.
#pragma once
#include <QHash>
#include <QJsonObject>
#include <QStringList>

class QWidget;

namespace settingsx {

QStringList groups();                                  // a csoportok azonosítói (a megjelenítés sorrendjében)
QString groupName(const QString &group);
QString groupOf(const QString &key);                   // melyik csoportba tartozik egy kulcs
bool isSecret(const QString &key);                     // jelszó, token: csak külön kérésre kerül a fájlba

QJsonObject exportSettings(const QStringList &groups, bool secrets, int *count = nullptr);
// A fájl beállításai közül a megadott csoportokat beírja; hány kulcs lett.
int importSettings(const QJsonObject &doc, const QStringList &groups);
QHash<QString, int> countByGroup(const QJsonObject &doc);

void exportDialog(QWidget *parent);
bool importDialog(QWidget *parent);                    // igaz, ha a következő indításra előkészített valamit
QString pendingPath();
int applyPending();                                    // induláskor: a függőben lévő importálás betöltése; hány kulcs

} // namespace settingsx
