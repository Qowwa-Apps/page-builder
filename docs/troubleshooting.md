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
| `php artisan migrate` fails with "table already exists" | The migration was published. Delete the published copy |

## Known limitations

| Limitation | What to do |
|---|---|
| Blocks registered only with `->blocks()` do not appear on public pages | Register them in `config('page-builder.blocks')` |
| **Duplicate** does not check the `create` permission | Remove the action in your own resource, or give it `->authorize()` |
| An open editor keeps working after the user's edit permission is removed | End the user's session |
| Editor requests are trusted: a manipulated request can save invalid content and break that page | Give edit access only to trusted users |
| Multi-tenant panels are not supported | Do not use the plugin on a tenant panel |
| Links like `www.example.com` become `#` | Include `https://` |
| The Card button ignores `button.solid.primary` | Also map `button.primary` |
| Colours and gaps set only in CSS, including by the Tailwind adapter, are partly ignored | Set them in `tokens` in the config |
| The interface is in English only | Override the published views. Form labels cannot be translated yet |
| Gallery, carousel and card images have empty alt text | Use the Image block where a description matters |
