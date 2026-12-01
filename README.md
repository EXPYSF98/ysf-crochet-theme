# 🧶 YSF Crochet - WordPress Theme

[![Version](https://img.shields.io/badge/version-1.4.0-blue.svg)](https://github.com/EXPYSF98/ysf-crochet-theme/releases)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b.svg?logo=wordpress)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg?logo=php)](https://php.net)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-green.svg)](http://www.gnu.org/licenses/gpl-2.0.html)

**YSF Crochet** is a modern, ultra-fast, and responsive WordPress theme dedicated to **Crochet Patterns, Amigurumi, Knitting, and Handmade Crafts**. Designed with a warm scrapbook and polaroid aesthetic, it provides bloggers and crafters with full design flexibility, high-performance optimization, and automated workflows.

---

## ✨ Features

- 🎨 **Scrapbook & Polaroid Design** — Cozy craft aesthetics featuring polaroid photo cards, tape effects, and elegant typography.
- ⚡ **Ultra-Fast Performance** — Lightweight, clean vanilla JS and optimized CSS for 95+ PageSpeed scores.
- 🔄 **Native 1-Click GitHub Auto-Updater** — Seamless updates directly inside WordPress (`Appearance > Themes` & `Dashboard > Updates`) without needing manual ZIP uploads.
- 📌 **YSF Crochet Spy & Auto-Pilot** — Built-in integration for Pinterest craft pins and content curation.
- 🎛️ **Comprehensive Customizer** — Easily configure colors, fonts, layout widths, hero banners, and grid columns via standard WordPress Customizer.
- 🔐 **REST API Automation & Auth** — Custom secure endpoints for headless workflows and automated post publishing.
- 🗺️ **Built-in XML Sitemap & SEO** — Optimized OpenGraph tags, schema markup, and clean sitemap generation.
- 📱 **100% Fully Responsive** — Pixel-perfect display across mobile, tablet, and desktop devices.

---

## 🚀 Installation

### Option 1: Install via WordPress Admin (Recommended)
1. Download the latest release `.zip` from [Releases](https://github.com/EXPYSF98/ysf-crochet-theme/releases/latest).
2. Go to your WordPress Dashboard: **Appearance > Themes > Add New > Upload Theme**.
3. Choose the `.zip` file and click **Install Now**.
4. Click **Activate**.

### Option 2: Clone via Git
```bash
cd wp-content/themes/
git clone https://github.com/EXPYSF98/ysf-crochet-theme.git ysf-crochet
```

---

## 🔄 1-Click Auto-Updates

The theme includes a built-in **GitHub Auto-Updater** (`inc/github-updater.php`). 

Whenever a new release is published to this GitHub repository:
1. WordPress automatically detects the new version.
2. A notification appears in **Appearance > Themes** and **Dashboard > Updates**.
3. Clicking **Update now** downloads the latest release directly from GitHub and updates the theme files in one click!

> 💡 **Tip:** To force WordPress to check for updates immediately, go to **Dashboard > Updates** and click **Check Again**.

---

## 🛠️ How to Publish a New Release (For Developers)

Use the automated `release.sh` script to bump versions, commit, push, and create a GitHub release in one single command:

```bash
# Make sure the script is executable (first time only)
chmod +x release.sh

# Run the release script with version and changelog message
./release.sh 1.2.1 "Fixed grid layout and updated updater cache"
```

The script will automatically:
1. Update `Version: x.x.x` in `style.css`.
2. Commit all changes to git.
3. Push changes to the `main` branch.
4. Create and push the Git tag (e.g. `v1.2.1`).
5. Trigger the update notice on all installed WordPress sites!

---

## 📁 Theme Structure

```text
ysf-crochet-theme/
├── assets/                  # CSS, JavaScript, and font assets
│   ├── css/
│   └── js/
├── inc/                     # Core theme modules & integrations
│   ├── custom-avatar.php    # User avatar management
│   ├── customizer.php       # WordPress Customizer controls
│   ├── github-updater.php   # GitHub 1-click auto-updater
│   ├── sitemap.php          # SEO XML sitemap generator
│   ├── wpcode.php           # Custom code snippets runner
│   ├── ysf-api-auth.php     # Custom API authentication
│   └── ysf-crochet-spy.php  # Pinterest scraper & auto-pilot
├── template-parts/          # Reusable template components
├── front-page.php           # Custom homepage template
├── single.php               # Single pattern/post template
├── archive.php              # Category & archive template
├── header.php               # Theme header
├── footer.php               # Theme footer
├── functions.php            # Main theme setup & hook definitions
├── release.sh               # 1-Click release publisher script
├── screenshot.png           # WordPress theme preview screenshot
├── style.css                # Main stylesheet & theme metadata
└── README.md                # Project documentation
```

---

## 📋 Requirements

- **WordPress:** 5.8 or higher
- **PHP:** 7.4, 8.0, 8.1, or 8.2+
- **MySQL / MariaDB:** 5.6+

---

## 👤 Author

Developed with ❤️ by **YSF Blog & Crochet**:
- **Author:** Youssef Elbazar
- **Instagram:** [@youssef_elbazar](https://www.instagram.com/youssef_elbazar)
- **GitHub:** [@EXPYSF98](https://github.com/EXPYSF98)

---

## 📄 License

This theme is open-source software licensed under the [GNU General Public License v2.0 or later](http://www.gnu.org/licenses/gpl-2.0.html).
