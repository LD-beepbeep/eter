# Éter Radio (WordPress plugin) 2.0

Now playing, Up next, Most played and Song request blocks for your site, fed live by the Éter playout.
Requires PHP 7.3 or newer and WordPress 5.8 or newer.

2.0 is a drop-in replacement for 1.x: same folder, same REST routes (`eter/v1`), same options and requests table.
Replace the plugin files and the key and the connection with Éter keep working. Éter needs no change.

## Install

1. Upload the `eter-radio` folder to `wp-content/plugins/` (or install the zip) and activate it.
2. *Settings → Éter Radio* shows the website address and the key. Enter both in Éter under *Settings → Website*.
3. Add the blocks (Widgets category) or use the shortcodes.

| Block | Shortcode |
|---|---|
| Now playing | `[eter_now_playing progress="yes"]` |
| Up next | `[eter_up_next count="5" times="yes"]` |
| Most played | `[eter_most_played period="week" count="10" plays="yes"]` (`period`: day, week, month) |
| Song request | `[eter_request]` |

All shortcodes also take `heading="…"` (the heading text) and `header="no"` (no heading at all).

## Styling with CSS

Nothing about the look is fixed in PHP or JavaScript. The plugin writes plain markup with a class on every element,
and the bundled stylesheet is only a set of CSS variables plus rules that use them. The default look is the dark
teal / lime / gold look of the RadioDJ plugin, including the glowing round rank numbers of the top list.

*Settings → Éter Radio* has two settings for it:

- **Stylesheet**: *Éter default*, or *None* (no styling at all, so your theme and your own CSS do everything).
- **Your CSS**: loaded after the stylesheet, on every page with an Éter block and in the block editor.

You can also put the CSS in your theme or in *Appearance → Customize → Additional CSS*.

The bundled rules use `:where()`, so they have the lowest possible specificity: `.eter-artist { color: red }` is
enough to override them, no `!important` needed.

### Colours, fonts, background

```css
.eter-block {
    --eter-primary: #e91e63;                 /* accent, buttons, rank ring */
    --eter-bg: #101010;
    --eter-text: #fff;
    --eter-font: Georgia, serif;
    --eter-font-size: 16px;
    --eter-radius: 14px;
    --eter-bg-image: url(/wp-content/uploads/studio.jpg);   /* a picture behind the whole block */
    --eter-header-bg: #e91e63;               /* any CSS background, also a picture */
}
```

All variables are listed at the top of `assets/eter-radio.css`: colours, typography, spacing, the heading bar, the rank
circles (size, colours, glow for the top 3 and for 4–10), the progress bar.

### Layout

```css
/* up next: artist and title on one line again */
.eter-next .eter-track { flex-direction: row; }
.eter-next .eter-sep { display: inline; }

/* most played as two columns */
.eter-top .eter-list { display: grid; grid-template-columns: 1fr 1fr; }

/* no heading, no play counts, plain numbers instead of circles */
.eter-header { display: none; }
.eter-plays { display: none; }
.eter-position { background: none; border: 0; box-shadow: none; color: inherit; }

/* a picture for the winner */
.eter-rank-1 { background: url(/wp-content/uploads/gold.svg) center / contain no-repeat; color: transparent; }
```

### The markup

```
.eter-block.eter-now | .eter-next | .eter-top | .eter-request
  .eter-header > .eter-header-text
  now:      .eter-body > .eter-track | .eter-muted         .eter-progress > .eter-progress-bar
  next:     ol.eter-list > li.eter-item[.eter-is-request] > .eter-time + .eter-track
  top:      ol.eter-list.eter-ranked > li.eter-item > .eter-position + .eter-track + .eter-plays
  request:  .eter-closed | .eter-open > .eter-search + ul.eter-results > li.eter-item > .eter-result + .eter-button + .eter-error
            .eter-mine > .eter-mine-title + .eter-mine-status (.eter-status-queued, -played, -rejected …)
.eter-track > .eter-artist + .eter-sep + .eter-title [+ .eter-badge]
.eter-position.eter-rank-N  with .eter-rank-top (places 1–3) or .eter-rank-high (places 4–10)
```

The server renders this markup, and `assets/eter-radio.js` builds the same markup when it refreshes the blocks, so
your CSS applies both to the first paint and to live updates.

## What changed from 1.x

- Markup and CSS rebuilt around classes and CSS variables; nothing is styled inline. Class names changed
  (e.g. `.eter-ranked` list items now carry `.eter-item`, `.eter-position`): **custom CSS written for 1.x needs a check.**
- Blocks have a heading bar by default (the block's name); switch it off per block, with `header="no"`, or in CSS.
- PHP 7.3 compatible (1.x asked for 7.4). The plugin checks the PHP version on load.
- Code split into namespaced classes (`Eter\Radio\…`, autoloaded from `includes/`): Settings, State, Catalog, Requests,
  Rest, Render (all the markup in one place), Blocks, Admin, I18n.
- Accent-insensitive request search also works on servers without the mbstring extension.
- `uninstall.php` removes the options and the requests table when the plugin is deleted.
