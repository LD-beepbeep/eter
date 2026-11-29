# Éter Radio (WordPress plugin) 2.1.0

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
  Under the box are about 40 ready-made examples (colours, fonts, Google Fonts, pictures, rank numbers, layout) that you
  can copy or add to your CSS with one click.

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
/* up next: artist and title on one line again, the request tag right after them */
.eter-next .eter-track { display: block; }
.eter-next .eter-sep { display: inline; }
.eter-next .eter-badge { margin-left: 8px; }

/* most played as two columns */
.eter-top .eter-list { display: grid; grid-template-columns: 1fr 1fr; }

/* no heading, no play counts, plain numbers instead of circles */
.eter-header { display: none; }
.eter-plays { display: none; }
.eter-position { background: none; border: 0; box-shadow: none; color: inherit; }

/* a picture for the winner */
.eter-rank-1 { background: url(/wp-content/uploads/gold.svg) center / contain no-repeat; color: transparent; }
```

### Progress bar (Now playing)

The bar under the track that fills while it plays. Its look comes from three variables on `.eter-block` (or `.eter-now`
for that block only):

| Variable | Default | What it does |
|---|---|---|
| `--eter-progress-height` | `4px` | thickness of the bar |
| `--eter-progress-fill` | `var(--eter-accent)` (lime) | the moving part |
| `--eter-progress-track` | `rgba(255, 255, 255, 0.12)` | the empty part behind it |

```css
.eter-block {
    --eter-progress-height: 8px;                      /* twice as thick */
    --eter-progress-fill: #ff5722;
    --eter-progress-track: rgba(255, 255, 255, .2);
}
```

The elements are `.eter-progress` (the track) and `.eter-progress-bar` (the moving part), so `.eter-progress { border-radius: 4px; }`
works too. Hide it with the block's "Show progress bar" switch, `progress="no"` on the shortcode, or
`.eter-progress { display: none; }`.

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

## Changelog

- **2.1.0**: the settings page has a Shortcodes section with every option, and a collapsible list of CSS examples
  with Copy / Add to my CSS buttons. `@import` lines in your CSS (Google Fonts) are moved to the start automatically,
  where they have to be. All bundled rules now have single-class weight, so `.eter-rank-1 { … }` is enough to override them.
- **2.0.1**: Up next shows the request tag at the right, vertically centred next to artist and title. The progress bar
  variables are documented here and in the admin help; the Now playing, Up next and Song request styles were
  restored after a broken selector in the stylesheet.
- **2.0.0**: rebuilt around CSS classes and variables, PHP 7.3.


## Some Pictures how it can been seen on the wordpress website but you are in control

<img width="898" height="675" alt="wpscrn1" src="https://github.com/user-attachments/assets/5acad8c1-06a6-461e-a219-e0c78302b33e" />
<img width="917" height="515" alt="wpscrn2" src="https://github.com/user-attachments/assets/64a2fbda-a10c-4502-be84-44b4a9c3d40e" />
<img width="915" height="223" alt="wpscrn3" src="https://github.com/user-attachments/assets/d7e60dc7-2c23-449c-ad51-a3980f9f5fac" />
<img width="892" height="392" alt="wpscrn4" src="https://github.com/user-attachments/assets/e0c26796-e50b-4d79-87af-636a42bb8bab" />
<img width="1725" height="911" alt="wpscrn5" src="https://github.com/user-attachments/assets/c841cd09-8a0c-4bd8-9c0c-4545a391d640" />
