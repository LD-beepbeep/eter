#pragma once
#include <QDateTime>
#include <QObject>
#include <QString>
#include <QStringList>

class QNetworkAccessManager;
class QTimer;

// Frissítés-kezelő (Beállítások → Általános és hang → Frissítések): indítás után és naponta egyszer lekérdezi a GitHubtól
// a legfrissebb kiadást (laczfy001/eter), és ha az újabb a futó verziónál, jelez. Nem tölt le és nem telepít semmit: a
// letöltés a kiadás oldalán, a böngészőben történik. A beállítások gépenként (QSettings „update/…”).
class UpdateCheck : public QObject {
    Q_OBJECT
public:
    struct Release {
        QString version;             // „0.41.3” (a címke „v” nélkül)
        QString name, notes, url;    // a kiadás címe, leírása (Markdown) és oldala
        QDateTime published;
        QStringList assets;          // a letölthető fájlok neve
        bool prerelease = false;
    };

    explicit UpdateCheck(QObject *parent = nullptr);

    static bool enabled();
    static void setEnabled(bool on);
    static bool includePrereleases();
    static void setIncludePrereleases(bool on);
    static QString skippedVersion();
    static void setSkippedVersion(const QString &v);
    static QDateTime lastCheck();
    // a > b? (pontokkal tagolt számok; „0.41.10” > „0.41.9”)
    static bool newer(const QString &a, const QString &b);

    void start();                    // ütemezés: 30 mp múlva, utána óránként nézi, eltelt-e egy nap
    void checkNow(bool manual);      // manual: a „Keresés most” gomb (akkor is, ha ki van kapcsolva)
    bool hasUpdate() const { return has_; }
    Release latest() const { return latest_; }

signals:
    void updateAvailable(const UpdateCheck::Release &r);   // újabb verzió (és nem rejtették el)
    void checked(bool ok, const QString &message);         // minden lekérdezés után (a beállítások lapjának)

private:
    QNetworkAccessManager *net_ = nullptr;
    QTimer *timer_ = nullptr;
    bool busy_ = false, has_ = false;
    Release latest_;
};
