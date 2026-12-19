# DefencePostInd — WordPress Theme (`defencepostind`)

Live custom WordPress theme for **https://defencepostind.com/** (baseline synced from live Hostinger site, v2.1.6).

## Deployment Flow
1. Edit theme files locally in `G:\defencepost\site-repo`
2. Commit and push to `origin/main` (`git@github.com:Defenceostind/Defencepostind.git`)
3. Deploy to Hostinger via `/home/u449497975/bin/deploy-theme.sh` (pulls from GitHub into `/home/u449497975/repos/defencepostind-theme`, rsyncs theme files cleanly to `public_html/wp-content/themes/defencepostind/`, and purges LiteSpeed cache).

> Note: WordPress core, `wp-config.php`, plugins, uploads, and the database are intentionally excluded from this repository.
