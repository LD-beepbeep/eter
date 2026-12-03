// Parancskereső (Ctrl+K): egy mező, amely egyszerre keres számot a hangtárban, cartwall gombot, oldalt és a menük
// műveleteit, és billentyűvel végrehajtja. „>” elöl: csak műveletek és oldalak; „#” elöl: csak a cartwall.
#pragma once
#include <QDialog>
#include <QVector>
#include <functional>

class QLineEdit;
class QListWidget;
class QLabel;

class CommandPalette : public QDialog {
    Q_OBJECT
public:
    enum Section { Recent, Items, Carts, Actions };
    // mod: 0 = Enter, 1 = Alt+Enter, 2 = Ctrl+Enter
    struct Entry {
        Section section = Actions;
        QString title, detail, hint;     // hint: jobb oldalt (gyorsbillentyű vagy a lehetőségek)
        QString key;                     // a „legutóbbiak” azonosítója (üres: nem kerül oda)
        std::function<void(int mod)> run;
    };
    using Search = std::function<QVector<Entry>(const QStringList &words, int limit)>;

    CommandPalette(QVector<Entry> fixed, Search items, QWidget *parent);
    void setQuery(const QString &text);  // fejlesztői ellenőrzéshez is
    int resultCount() const;
    void activateCurrent(int mod);

    static QString fold(const QString &s);   // kisbetűs, ékezet nélkül (a kereséshez)

protected:
    bool eventFilter(QObject *obj, QEvent *ev) override;

private:
    void refresh();
    QVector<Entry> fixed_, shown_;
    Search items_;
    QLineEdit *edit_;
    QListWidget *list_;
    QLabel *foot_;
};
