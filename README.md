# WP-Prompt-Able

A free WordPress block theme you can redesign and edit by asking your AI assistant. It has a built-in [MCP](https://modelcontextprotocol.io/) connection, so Claude or any other MCP-capable assistant can change your site's design and content with a set of named, permission-checked actions.

## Install

1. Download `wp-prompt-able.zip` from the [latest release](https://github.com/Ernie-Santamina/wp-prompt-able/releases/latest). Use this file, not GitHub's "Source code" download, which leaves out the bundled MCP library.
2. In WordPress, go to **Appearance → Themes → Add Theme → Upload Theme**, then install and activate it.
3. Open **WP-Prompt-Able** in the admin sidebar, turn on AI Access and follow the connection steps.

Requires WordPress 6.9+ and PHP 7.4+.

## What your AI can do

| Design | Content |
|---|---|
| Read the design system | List and read posts and pages |
| Change colors, fonts and font sizes | Create and update posts and pages |
| Read and edit templates and template parts | Upload images from a URL |
| List and insert block patterns | Read and update navigation menus |

- AI Access is off until you turn it on, with separate switches for design and content.
- The AI has the permissions of the WordPress user it connects as, and nothing more.
- Every change is listed in an activity log.

## Free and paid

| | WP-Prompt-Able (free) | [Promptable](https://wordpress.couchcoder.shop/promptable/) (paid) |
|---|---|---|
| Theme and Site Editor | ✓ | ✓ |
| AI design and content editing | ✓ | ✓ |
| Activity log | ✓ | ✓ |
| Design backup and restore | – | ✓ |
| Footer credit | Shown | Removed |

## Development

```bash
composer install
```

Then link or copy this folder to `wp-content/themes/couchcoder`. The folder has to be named `couchcoder`, because templates and saved designs refer to it.

## License

[GPL-2.0-or-later](LICENSE). The bundled Inter font is under the SIL Open Font License 1.1.
