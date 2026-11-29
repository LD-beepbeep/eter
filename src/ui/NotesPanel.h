// Jegyzetek panel (Ablakok → Jegyzetek): szabad szöveges jegyzetfüzet a stúdióban (teendők, hirdetések, telefonszámok,
// az adás menete). Gépelés közben magától menti az adatbázisba, így újraindítás után is megvan, és ha az Éter SQL
// szerverrel dolgozik, a többi gépen is ugyanaz látszik.
#pragma once

#include <QWidget>

class Database;
class QLabel;
class QPlainTextEdit;
class QTimer;

class NotesPanel : public QWidget {
    Q_OBJECT
public:
    explicit NotesPanel(Database *db, QWidget *parent = nullptr);
    ~NotesPanel() override;

protected:
    void showEvent(QShowEvent *e) override;

private:
    void save();
    void load();

    Database *db_;
    QPlainTextEdit *edit_;
    QLabel *status_;
    QTimer *saveTimer_;
    bool loading_ = false;
};
