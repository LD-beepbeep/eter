#include "i18n.h"
#include "SettingsTransfer.h"

#include <QBuffer>
#include <QCheckBox>
#include <QCoreApplication>
#include <QDataStream>
#include <QDateTime>
#include <QDialog>
#include <QDialogButtonBox>
#include <QDir>
#include <QFile>
#include <QFileDialog>
#include <QFileInfo>
#include <QHash>
#include <QJsonArray>
#include <QJsonDocument>
#include <QLabel>
#include <QMessageBox>
#include <QPushButton>
#include <QRegularExpression>
#include <QSettings>
#include <QStandardPaths>
#include <QVBoxLayout>

namespace settingsx {

namespace {

struct Group {
    const char *id;
    const char *name;
    QStringList prefixes;
};

const QVector<Group> &table()
{
    static const QVector<Group> t = {
        {"ui", QT_TRANSLATE_NOOP("", "Felület, elrendezések és panelek"),
         {"ui", "window", "playlist", "library", "editor", "palette", "text", "application"}},
        {"audio", QT_TRANSLATE_NOOP("", "Hangeszközök, keverő, mikrofon"), {"audio", "mixer", "mix", "decoder", "mic"}},
        {"midi", QT_TRANSLATE_NOOP("", "MIDI vezérlők és hozzárendelések"), {"midi"}},
        {"webhooks", QT_TRANSLATE_NOOP("", "Webhookok"), {"webhooks"}},
        {"output", QT_TRANSLATE_NOOP("", "Stream, adásrögzítés, mentés, mixdown"), {"stream", "logger", "backup", "mixdown"}},
        {"net", QT_TRANSLATE_NOOP("", "Kapcsolatok (távoli elérés, SQL szerver, weboldal, most szól, frissítés)"),
         {"remote", "remoteEditor", "sql", "web", "nowplaying", "update", "database"}},
        {"analysis", QT_TRANSLATE_NOOP("", "Háttérelemzés"), {"analysis"}},
        {"other", QT_TRANSLATE_NOOP("", "Egyéb"), {}},
    };
    return t;
}

// A QSettings értéke JSON-ként: a szöveg, szám, logikai érték és szöveglista maga; minden más (ablakállapot,
// méret, bájtsor) QDataStream-mel kódolva, base64-ben.
QJsonValue toJson(const QVariant &v)
{
    switch (v.typeId()) {
    case QMetaType::QString: return v.toString();
    case QMetaType::Bool: return v.toBool();
    case QMetaType::Int:
    case QMetaType::LongLong:
    case QMetaType::UInt: return double(v.toLongLong());
    case QMetaType::Double: return v.toDouble();
    case QMetaType::QStringList: return QJsonArray::fromStringList(v.toStringList());
    default: break;
    }
    QByteArray raw;
    QDataStream out(&raw, QIODevice::WriteOnly);
    out.setVersion(QDataStream::Qt_6_0);
    out << v;
    return QJsonObject{{"$qvariant", QString::fromLatin1(raw.toBase64())}};
}

QVariant fromJson(const QJsonValue &j)
{
    if (j.isObject() && j.toObject().contains("$qvariant")) {
        QByteArray raw = QByteArray::fromBase64(j.toObject().value("$qvariant").toString().toLatin1());
        QDataStream in(&raw, QIODevice::ReadOnly);
        in.setVersion(QDataStream::Qt_6_0);
        QVariant v;
        in >> v;
        return v;
    }
    if (j.isArray()) {
        QStringList l;
        for (const QJsonValue &x : j.toArray()) l << x.toString();
        return l;
    }
    if (j.isDouble()) {
        const double d = j.toDouble();
        if (d == double(qint64(d))) return QVariant(qint64(d));
        return d;
    }
    return j.toVariant();
}

} // namespace

QStringList groups()
{
    QStringList out;
    for (const Group &g : table()) out << QString::fromLatin1(g.id);
    return out;
}

QString groupName(const QString &group)
{
    for (const Group &g : table())
        if (group == QLatin1String(g.id)) return i18n::text(g.name);
    return group;
}

QString groupOf(const QString &key)
{
    const QString prefix = key.section(QLatin1Char('/'), 0, 0);
    for (const Group &g : table())
        if (g.prefixes.contains(prefix)) return QString::fromLatin1(g.id);
    return QStringLiteral("other");
}

bool isSecret(const QString &key)
{
    static const QRegularExpression re(QStringLiteral("pass|token|secret|apikey|api_key|credential"),
                                       QRegularExpression::CaseInsensitiveOption);
    return re.match(key.section(QLatin1Char('/'), -1)).hasMatch();
}

QJsonObject exportSettings(const QStringList &groups, bool secrets, int *count)
{
    QSettings s;
    QJsonObject values;
    for (const QString &key : s.allKeys()) {
        if (!groups.contains(groupOf(key))) continue;
        if (!secrets && isSecret(key)) continue;
        values.insert(key, toJson(s.value(key)));
    }
    if (count) *count = int(values.size());
    return QJsonObject{{"format", "eter-settings"},
                       {"version", 1},
                       {"app", QCoreApplication::applicationVersion()},
                       {"exported", QDateTime::currentDateTime().toString(Qt::ISODate)},
                       {"secrets", secrets},
                       {"settings", values}};
}

QHash<QString, int> countByGroup(const QJsonObject &doc)
{
    QHash<QString, int> n;
    const QJsonObject values = doc.value("settings").toObject();
    for (auto it = values.begin(); it != values.end(); ++it) ++n[groupOf(it.key())];
    return n;
}

int importSettings(const QJsonObject &doc, const QStringList &groups)
{
    QSettings s;
    int n = 0;
    const QJsonObject values = doc.value("settings").toObject();
    for (auto it = values.begin(); it != values.end(); ++it) {
        if (!groups.contains(groupOf(it.key()))) continue;
        s.setValue(it.key(), fromJson(it.value()));
        ++n;
    }
    s.sync();
    return n;
}

// Közös ablak: csoportonként egy jelölőnégyzet (a darabszámmal).
static QStringList chooseGroups(QWidget *parent, const QString &title, const QString &text, const QHash<QString, int> &counts,
                                QCheckBox **secretsBox, const QString &okText)
{
    QDialog dlg(parent);
    dlg.setWindowTitle(title);
    auto *v = new QVBoxLayout(&dlg);
    auto *lead = new QLabel(text);
    lead->setWordWrap(true);
    v->addWidget(lead);
    QHash<QString, QCheckBox *> boxes;
    for (const QString &g : groups()) {
        const int n = counts.value(g);
        if (n == 0) continue;
        auto *c = new QCheckBox(QStringLiteral("%1  (%2)").arg(groupName(g)).arg(n));
        c->setChecked(true);
        boxes.insert(g, c);
        v->addWidget(c);
    }
    if (secretsBox) {
        *secretsBox = new QCheckBox(TR("Jelszavak és tokenek is (a fájlt ilyenkor bizalmasan kezeld)"));
        (*secretsBox)->setParent(&dlg);
        v->addSpacing(6);
        v->addWidget(*secretsBox);
    }
    auto *bb = new QDialogButtonBox(QDialogButtonBox::Ok | QDialogButtonBox::Cancel);
    bb->button(QDialogButtonBox::Ok)->setText(okText);
    QObject::connect(bb, &QDialogButtonBox::accepted, &dlg, &QDialog::accept);
    QObject::connect(bb, &QDialogButtonBox::rejected, &dlg, &QDialog::reject);
    v->addWidget(bb);
    if (dlg.exec() != QDialog::Accepted) return {};
    QStringList out;
    for (auto it = boxes.begin(); it != boxes.end(); ++it)
        if (it.value()->isChecked()) out << it.key();
    if (secretsBox) *secretsBox = (*secretsBox)->isChecked() ? *secretsBox : nullptr;
    return out;
}

void exportDialog(QWidget *parent)
{
    QSettings s;
    QHash<QString, int> counts;
    for (const QString &key : s.allKeys()) ++counts[groupOf(key)];
    QCheckBox *secrets = nullptr;
    const QStringList chosen = chooseGroups(parent, TR("Beállítások exportálása"),
                                            TR("Ezen a gépen tárolt beállítások mentése egy fájlba (például új gépre költözéshez). "
                                               "A hangtár, a playlistek és az ütemező az adatbázisban vannak, azok nem ide tartoznak."),
                                            counts, &secrets, TR("Mentés…"));
    if (chosen.isEmpty()) return;
    const QString def = QDir(QStandardPaths::writableLocation(QStandardPaths::DocumentsLocation))
                            .filePath(QStringLiteral("eter-beallitasok-%1.json").arg(QDate::currentDate().toString("yyyy-MM-dd")));
    const QString path = QFileDialog::getSaveFileName(parent, TR("Beállítások exportálása"), def, TR("Éter beállítások (*.json)"));
    if (path.isEmpty()) return;
    int n = 0;
    const QJsonObject doc = exportSettings(chosen, secrets != nullptr, &n);
    QFile f(path);
    if (!f.open(QIODevice::WriteOnly | QIODevice::Truncate) || f.write(QJsonDocument(doc).toJson()) < 0) {
        QMessageBox::warning(parent, TR("Beállítások exportálása"), TR("A fájl nem írható: %1").arg(f.errorString()));
        return;
    }
    QMessageBox::information(parent, TR("Beállítások exportálása"),
                             TR("%1 beállítás elmentve ide:\n%2").arg(n).arg(QDir::toNativeSeparators(path)));
}

bool importDialog(QWidget *parent)
{
    const QString path = QFileDialog::getOpenFileName(parent, TR("Beállítások importálása"),
                                                      QStandardPaths::writableLocation(QStandardPaths::DocumentsLocation),
                                                      TR("Éter beállítások (*.json)"));
    if (path.isEmpty()) return false;
    QFile f(path);
    const QJsonObject doc = f.open(QIODevice::ReadOnly) ? QJsonDocument::fromJson(f.readAll()).object() : QJsonObject();
    if (doc.value("format").toString() != QLatin1String("eter-settings")) {
        QMessageBox::warning(parent, TR("Beállítások importálása"), TR("Ez nem az Éterből exportált beállításfájl."));
        return false;
    }
    const QStringList chosen = chooseGroups(parent, TR("Beállítások importálása"),
                                            TR("A fájlban lévő beállítások (%1, Éter %2) felülírják az itteni megfelelőiket. "
                                               "Melyek kerüljenek be?")
                                                .arg(QDateTime::fromString(doc.value("exported").toString(), Qt::ISODate).toString("yyyy-MM-dd HH:mm"),
                                                     doc.value("app").toString()),
                                            countByGroup(doc), nullptr, TR("Importálás"));
    if (chosen.isEmpty()) return false;
    // A futó program kilépéskor visszaírná a saját állapotát (ablakok, elrendezés), ezért a betöltés a következő
    // indításkor történik, mielőtt bármi beolvasná a beállításokat.
    QJsonObject pending = doc;
    QJsonObject values;
    int n = 0;
    const QJsonObject all = doc.value("settings").toObject();
    for (auto it = all.begin(); it != all.end(); ++it)
        if (chosen.contains(groupOf(it.key()))) {
            values.insert(it.key(), it.value());
            ++n;
        }
    pending.insert("settings", values);
    QDir().mkpath(QFileInfo(pendingPath()).absolutePath());
    QFile out(pendingPath());
    if (!out.open(QIODevice::WriteOnly | QIODevice::Truncate) || out.write(QJsonDocument(pending).toJson()) < 0) {
        QMessageBox::warning(parent, TR("Beállítások importálása"), TR("A fájl nem írható: %1").arg(out.errorString()));
        return false;
    }
    QMessageBox::information(parent, TR("Beállítások importálása"),
                             TR("%1 beállítás az Éter következő indításakor töltődik be. Lépj ki, és indítsd újra a programot.").arg(n));
    return n > 0;
}

QString pendingPath()
{
    return QDir(QStandardPaths::writableLocation(QStandardPaths::AppConfigLocation)).filePath(QStringLiteral("pending-settings.json"));
}

int applyPending()
{
    QFile f(pendingPath());
    if (!f.exists() || !f.open(QIODevice::ReadOnly)) return 0;
    const QJsonObject doc = QJsonDocument::fromJson(f.readAll()).object();
    f.close();
    f.remove();
    if (doc.value("format").toString() != QLatin1String("eter-settings")) return 0;
    return importSettings(doc, groups());
}

} // namespace settingsx
