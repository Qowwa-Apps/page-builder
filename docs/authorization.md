# Authorization and security

## Who can edit

Editing follows the resource's `canEdit()`. As with any Filament resource, **without a policy every user who can open the panel can edit and publish pages**, and published pages are public. Add a policy for your page model:

```php
class PagePolicy
{
    public function viewAny(User $user): bool { return $user->can('manage pages'); }
    public function create(User $user): bool { return $user->can('manage pages'); }
    public function update(User $user, Page $page): bool { return $user->can('manage pages'); }
    public function delete(User $user, Page $page): bool { return $user->can('manage pages'); }
}
```

The editor canvas is served inside the panel's authentication middleware and also checks `canEdit()`. Give edit access only to users you trust.

## What the package protects

- Text block HTML is sanitised on output. Every other value is escaped.
- Link fields accept only `https://`, `http://`, `/`, `#`, `mailto:` and `tel:` addresses.
- Video embeds are limited to the supported providers (YouTube, Vimeo, Dailymotion, Loom, Wistia).
- Short Google Maps links are resolved by your server, only through Google hosts, with a timeout and a limit on redirects.
- Messages between the editor and the canvas check origin and source on both sides.

## What you are responsible for

- **Privacy and consent.** Videos and maps are third-party iframes. Consider your obligations before embedding them.
- **Content Security Policy.** A strict policy must allow the inline `<style>` and `<script>` the package prints, and the providers you embed.
- **Your own blocks.** Block views and settings are developer code. Escape everything your custom views print. See [Writing your own blocks](custom-blocks.md).
- **Tenancy.** Multi-tenant panels are not supported yet: the editor is not scoped to the current tenant.

## Reporting a vulnerability

Please do not open a public issue. Report security problems privately through [Report a vulnerability](https://github.com/Qowwa-Apps/page-builder/security/advisories/new) on GitHub. See the [security policy](https://github.com/Qowwa-Apps/page-builder/blob/main/.github/SECURITY.md).
