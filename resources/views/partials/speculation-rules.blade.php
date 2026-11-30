{{-- Faster page-to-page navigation: when the visitor hovers / starts tapping a link, the browser
     fetches the next page's HTML in advance (Chrome/Edge/Android). Prefetch only (no prerender), so
     no scripts or analytics run for pages that are not opened. Links with side effects are excluded. --}}
<script type="speculationrules">
{"prefetch":[{"where":{"and":[
  {"href_matches":"/*"},
  {"not":{"href_matches":["/admin*","/*/admin*","/*logout*","/*delete*","/*remove*","/*download*","/*export*","/*reset-password*","/*verify*","/*unsubscribe*","/*cart*","/*.pdf"]}},
  {"not":{"selector_matches":"[target=_blank], [download], [rel~=nofollow], .no-prefetch"}}
]},"eagerness":"moderate"}]}
</script>
