#include "i18n.h"
#include "CommandPalette.h"
#include "Theme.h"

#include <QApplication>
#include <QKeyEvent>
#include <QLabel>
#include <QLineEdit>
#include <QListWidget>
#include <QPainter>
#include <QSettings>
#include <QStyledItemDelegate>
#include <QVBoxLayout>

#include <algorithm>

namespace {

constexpr int kEntryRole = Qt::UserRole + 1;   // az elem indexe a shown_ tömbben (−1: fejléc)
constexpr int kDetailRole = Qt::UserRole + 2;
constexpr int kHintRole = Qt::UserRole + 3;

// Egy sor: cím (félkövér), mellette halványan a részletek, jobb szélen a gyorsbillentyű vagy a lehetőségek.
class Delegate : public QStyledItemDelegate {
public:
    using QStyledItemDelegate::QStyledItemDelegate;
    QSize sizeHint(const QStyleOptionViewItem &o, const QModelIndex &i) const override
    {
        const bool header = i.data(kEntryRole).toInt() < 0;
        return {o.rect.width(), header ? 26 : 34};
    }
    void paint(QPainter *p, const QStyleOptionViewItem &o, const QModelIndex &i) const override
    {
        p->save();
        const QRect r = o.rect;
        const bool header = i.data(kEntryRole).toInt() < 0;
        QFont f = o.font;
        if (header) {
            f.setPixelSize(11);
            f.setBold(true);
            f.setLetterSpacing(QFont::AbsoluteSpacing, 1);
            p->setFont(f);
            p->setPen(theme::c("#9aa3af"));
            p->drawText(r.adjusted(14, 4, -14, 0), Qt::AlignLeft | Qt::AlignVCenter, i.data(Qt::DisplayRole).toString());
            p->restore();
            return;
        }
        const bool sel = o.state & QStyle::State_Selected;
        if (sel) {
            p->fillRect(r, theme::c("#1d2430"));
            p->fillRect(QRect(r.left(), r.top(), 3, r.height()), theme::c("#f5a524"));
        }
        const QString hint = i.data(kHintRole).toString();
        QFont small = f;
        small.setPixelSize(12);
        int right = r.right() - 14;
        if (!hint.isEmpty() && sel) {
            p->setFont(small);
            const int w = std::min(QFontMetrics(small).horizontalAdvance(hint), r.width() * 3 / 5);
            p->setPen(theme::c("#9aa3af"));
            p->drawText(QRect(right - w, r.top(), w, r.height()), Qt::AlignRight | Qt::AlignVCenter,
                        QFontMetrics(small).elidedText(hint, Qt::ElideLeft, w));
            right -= w + 12;
        } else if (!hint.isEmpty() && hint.size() <= 16) {   // a gyorsbillentyű mindig látszik
            p->setFont(small);
            const int w = QFontMetrics(small).horizontalAdvance(hint);
            p->setPen(theme::c("#9aa3af"));
            p->drawText(QRect(right - w, r.top(), w, r.height()), Qt::AlignRight | Qt::AlignVCenter, hint);
            right -= w + 12;
        }
        QFont bold = f;
        bold.setBold(sel);
        p->setFont(bold);
        p->setPen(theme::c(sel ? "#ffffff" : "#e8eaed"));
        const QString title = i.data(Qt::DisplayRole).toString();
        const int avail = right - (r.left() + 14);
        const QString t = QFontMetrics(bold).elidedText(title, Qt::ElideRight, avail);
        const int tw = QFontMetrics(bold).horizontalAdvance(t);
        p->drawText(QRect(r.left() + 14, r.top(), avail, r.height()), Qt::AlignLeft | Qt::AlignVCenter, t);
        const QString detail = i.data(kDetailRole).toString();
        if (!detail.isEmpty() && tw + 30 < avail) {
            p->setFont(f);
            p->setPen(theme::c("#9aa3af"));
            const int dx = r.left() + 14 + tw + 8;
            p->drawText(QRect(dx, r.top(), right - dx, r.height()), Qt::AlignLeft | Qt::AlignVCenter,
                        QFontMetrics(f).elidedText(QStringLiteral("· ") + detail, Qt::ElideRight, right - dx));
        }
        p->restore();
    }
};

QString sectionName(CommandPalette::Section s)
{
    switch (s) {
    case CommandPalette::Recent: return TR("LEGUTÓBBIAK");
    case CommandPalette::Items: return TR("SZÁMOK");
    case CommandPalette::Carts: return TR("CARTWALL");
    default: return TR("MŰVELETEK ÉS OLDALAK");
    }
}

} // namespace

QString CommandPalette::fold(const QString &s)
{
    const QString d = s.toLower().normalized(QString::NormalizationForm_D);
    QString out;
    out.reserve(d.size());
    for (const QChar c : d)
        if (c.category() != QChar::Mark_NonSpacing) out += c;
    return out;
}

CommandPalette::CommandPalette(QVector<Entry> fixed, Search items, QWidget *parent)
    : QDialog(parent, Qt::FramelessWindowHint | Qt::Dialog), fixed_(std::move(fixed)), items_(std::move(items))
{
    setObjectName("commandPalette");
    setAttribute(Qt::WA_DeleteOnClose);
    setModal(true);
    resize(720, 470);
    auto *v = new QVBoxLayout(this);
    v->setContentsMargins(1, 1, 1, 1);
    v->setSpacing(0);
    edit_ = new QLineEdit;
    edit_->setObjectName("paletteEdit");
    edit_->setPlaceholderText(TR("Szám, cartwall gomb, oldal vagy művelet…"));
    edit_->setClearButtonEnabled(true);
    edit_->setAccessibleName(TR("Parancs vagy keresés"));
    QFont big = edit_->font();
    big.setPixelSize(16);
    edit_->setFont(big);
    edit_->setMinimumHeight(44);
    v->addWidget(edit_);
    list_ = new QListWidget;
    list_->setObjectName("paletteList");
    list_->setItemDelegate(new Delegate(list_));
    list_->setUniformItemSizes(false);
    list_->setFocusPolicy(Qt::NoFocus);
    list_->setFrameShape(QFrame::NoFrame);
    list_->setHorizontalScrollBarPolicy(Qt::ScrollBarAlwaysOff);
    v->addWidget(list_, 1);
    foot_ = new QLabel(TR("↑ ↓ választás · Enter végrehajtás · Esc bezárás · „>” elöl: csak műveletek · „#” elöl: csak cartwall"));
    foot_->setObjectName("small");
    foot_->setContentsMargins(14, 6, 14, 8);
    v->addWidget(foot_);
    theme::rawCss(this);
    setStyleSheet(QStringLiteral("#commandPalette { background: %1; border: 1px solid %2; }"
                                 "#paletteEdit { border: 0; border-bottom: 1px solid %3; padding: 0 14px; background: %1; }"
                                 "#paletteList { background: %1; }")
                      .arg(theme::c("#16191e").name(), theme::c("#3a404b").name(), theme::c("#23272e").name()));
    edit_->installEventFilter(this);
    connect(edit_, &QLineEdit::textChanged, this, &CommandPalette::refresh);
    connect(list_, &QListWidget::itemClicked, this, [this](QListWidgetItem *it) {
        list_->setCurrentItem(it);
        activateCurrent(0);
    });
    if (parent) {
        const QRect pr = parent->window()->geometry();
        move(pr.center().x() - width() / 2, pr.top() + std::min(110, pr.height() / 8));
    }
    refresh();
}

void CommandPalette::setQuery(const QString &text) { edit_->setText(text); }

int CommandPalette::resultCount() const { return int(shown_.size()); }

void CommandPalette::refresh()
{
    QString q = edit_->text().trimmed();
    enum { All, OnlyActions, OnlyCarts } scope = All;
    if (q.startsWith(QLatin1Char('>'))) {
        scope = OnlyActions;
        q = q.mid(1).trimmed();
    } else if (q.startsWith(QLatin1Char('#'))) {
        scope = OnlyCarts;
        q = q.mid(1).trimmed();
    }
    const QStringList words = fold(q).split(QLatin1Char(' '), Qt::SkipEmptyParts);
    auto matches = [&](const Entry &e, int *score) {
        const QString hay = fold(e.title + QLatin1Char(' ') + e.detail);
        for (const QString &w : words)
            if (!hay.contains(w)) return false;
        const QString t = fold(e.title);
        *score = words.isEmpty() ? 0 : (t.startsWith(words.first()) ? 0 : t.contains(words.first()) ? 1 : 2);
        return true;
    };
    shown_.clear();
    if (words.isEmpty() && scope == All) {
        // Üres mező: a legutóbb használtak, utána az oldalak és a műveletek.
        const QStringList recent = QSettings().value("palette/recent").toStringList();
        for (const QString &k : recent)
            for (const Entry &e : fixed_)
                if (e.key == k) {
                    Entry r = e;
                    r.section = Recent;
                    shown_.push_back(r);
                    break;
                }
        for (const Entry &e : fixed_)
            if (e.section == Actions) shown_.push_back(e);
    } else {
        QVector<QPair<int, Entry>> hits;
        if (scope == All && items_ && !words.isEmpty())
            for (const Entry &e : items_(words, 30)) hits.push_back({0, e});
        for (const Entry &e : fixed_) {
            if (scope == OnlyActions && e.section != Actions) continue;
            if (scope == OnlyCarts && e.section != Carts) continue;
            int s = 0;
            if (matches(e, &s)) hits.push_back({s, e});
        }
        // Szakaszonként, a szakaszon belül a pontszám szerint (a keresés sorrendje marad, ha egyforma).
        std::stable_sort(hits.begin(), hits.end(), [](const auto &a, const auto &b) {
            if (a.second.section != b.second.section) return a.second.section < b.second.section;
            return a.first < b.first;
        });
        for (const auto &h : hits) shown_.push_back(h.second);
    }
    list_->clear();
    int prev = -1;
    for (int i = 0; i < shown_.size(); ++i) {
        const Entry &e = shown_[i];
        if (e.section != prev) {
            auto *h = new QListWidgetItem(sectionName(e.section));
            h->setData(kEntryRole, -1);
            h->setFlags(Qt::NoItemFlags);
            list_->addItem(h);
            prev = e.section;
        }
        auto *it = new QListWidgetItem(e.title);
        it->setData(kEntryRole, i);
        it->setData(kDetailRole, e.detail);
        it->setData(kHintRole, e.hint);
        list_->addItem(it);
    }
    for (int r = 0; r < list_->count(); ++r)
        if (list_->item(r)->data(kEntryRole).toInt() >= 0) {
            list_->setCurrentRow(r);
            break;
        }
    if (shown_.isEmpty()) {
        auto *none = new QListWidgetItem(TR("Nincs találat"));
        none->setData(kEntryRole, -1);
        none->setFlags(Qt::NoItemFlags);
        list_->addItem(none);
    }
}

void CommandPalette::activateCurrent(int mod)
{
    QListWidgetItem *it = list_->currentItem();
    if (!it) return;
    const int idx = it->data(kEntryRole).toInt();
    if (idx < 0 || idx >= shown_.size()) return;
    const Entry e = shown_[idx];
    if (!e.key.isEmpty()) {
        QStringList recent = QSettings().value("palette/recent").toStringList();
        recent.removeAll(e.key);
        recent.prepend(e.key);
        while (recent.size() > 6) recent.removeLast();
        QSettings().setValue("palette/recent", recent);
    }
    close();
    if (e.run) e.run(mod);
}

bool CommandPalette::eventFilter(QObject *obj, QEvent *ev)
{
    if (obj == edit_ && ev->type() == QEvent::KeyPress) {
        auto *k = static_cast<QKeyEvent *>(ev);
        switch (k->key()) {
        case Qt::Key_Up:
        case Qt::Key_Down:
        case Qt::Key_PageUp:
        case Qt::Key_PageDown: {
            // A fejlécek kimaradnak (nem választhatók).
            int r = list_->currentRow();
            const int step = k->key() == Qt::Key_Up || k->key() == Qt::Key_PageUp ? -1 : 1;
            int n = k->key() == Qt::Key_PageUp || k->key() == Qt::Key_PageDown ? 8 : 1;
            for (int i = r + step; i >= 0 && i < list_->count() && n > 0; i += step)
                if (list_->item(i)->data(kEntryRole).toInt() >= 0) {
                    r = i;
                    --n;
                }
            list_->setCurrentRow(r);
            list_->scrollToItem(list_->currentItem());
            return true;
        }
        case Qt::Key_Return:
        case Qt::Key_Enter:
            activateCurrent(k->modifiers() & Qt::AltModifier ? 1 : k->modifiers() & Qt::ControlModifier ? 2 : 0);
            return true;
        case Qt::Key_Escape:
            close();
            return true;
        default: break;
        }
    }
    return QDialog::eventFilter(obj, ev);
}
