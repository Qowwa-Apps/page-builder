# Troubleshooting

| Symptom | Cause |
|---|---|
| Uploaded images are broken | Run `php artisan storage:link`. `APP_URL` must match the address you browse, including the port |
| Undo is disabled, drafts vanish | The cache store is not persistent. Use `database`, `redis` or `file` |
| The page looks unstyled | `stylesheets` is empty or the build is missing, or the layout lacks the `page-builder::partials.head` include |
| "Unknown block" in the editor, or a block missing on the site | The block is not in `config('page-builder.blocks')` |
| "Page builder theme [x] is not defined" | A page names a theme that was removed from the config |
| `/admin/pages` is not the builder | The default path is `/admin/page-builder/pages` |
| Resize grips are missing | The preview is narrower than 768px, where columns stack |

## Known limitations

| Limitation | What to do |
|---|---|
| Multi-tenant panels are not supported | Do not use the plugin on a tenant panel |
| Link fields need a full address. `www.example.com` works, but a bare word such as `contact` becomes `#` | Use `https://...` or a path starting with `/` |
| Only English is included | Add your language, see [Translations](translations.md) |
| Gallery, carousel and card images have empty alt text | Use the Image block where a description matters |
