# Docs Documentation Plugin

A clean, two-panel documentation plugin for WordPress that matches the screenshot layout.

## Installation

1. Upload the `docs-plugin` folder to `/wp-content/plugins/`
2. Activate the plugin from **WordPress Admin → Plugins**
3. Flush permalinks: go to **Settings → Permalinks** and click **Save Changes**

---

## Setup

### 1. Create Doc Categories
Go to **Documentation → Categories** in your WordPress admin and add your categories:
- Getting Started
- Topbar
- Pages Panel
- Utility Pages
- Elements Panel
- (etc.)

### 2. Create Docs (Posts)
Go to **Documentation → Add New Doc** and:
- Write your content in the editor
- Assign it to a **Doc Category** on the right
- Set the **Doc Order** (lower number = appears first in the list)
- Publish

### 3. Display the Documentation Page
Create a new WordPress **Page** and add this shortcode to the content:

```
[docs_page]
```

That's it! The page will show your full documentation layout.

---

## Features

- **Custom Post Type**: `docs` with its own admin menu (book icon)
- **Custom Taxonomy**: `doc_category` — hierarchical categories (like WordPress categories)
- **Accordion Sidebar**: Categories collapse/expand; the active category stays open
- **AJAX Navigation**: Clicking a doc loads content instantly without page reload
- **Live Search**: Type in the search box to filter docs by title
- **Doc Ordering**: Set a custom order for docs within each category via the meta box
- **Browser History**: Back/forward buttons work correctly
- **Responsive**: Stacks vertically on mobile screens
- **Shortcode**: `[docs_page]` — place anywhere

---

## Plugin Structure

```
docs-plugin/
├── docs-plugin.php          # Main plugin file
├── templates/
│   └── docs-page.php        # Shortcode template
├── assets/
│   ├── css/
│   │   └── docs.css         # All styles
│   └── js/
│       └── docs.js          # AJAX, accordion, search
└── README.md
```

---

## Customization

### Colors
All colors use CSS custom properties on `.docs-plugin-wrap`. You can override them in your theme's CSS:

```css
.docs-plugin-wrap {
    --docs-accent:       #e63946;   /* Change accent color */
    --docs-sidebar-w:    280px;     /* Change sidebar width */
}
```

### Width
Wrap the shortcode page in a full-width template for best results. The plugin fills 100% of its container.
# simple-documentation
