{{--
  "Download PDF" for the invoice print pages: opens Chrome's print window, where
  Destination "Save as PDF" saves exactly what the page prints. Chrome names the file
  after document.title, so for that moment the title becomes a clean file name built
  from the page title, e.g.
    "Proforma Invoice • GTMS/2026-27/PI339 • Tmt.P. Deivathal • GTMS"
      -> "Proforma_Invoice_GTMS-2026-27-PI339_Tmt.P._Deivathal"
  The title is put back after printing. Use: onclick="gtmsDownloadPdf()".
--}}
<script>
  (function () {
    function pdfFileName(title) {
      var parts = String(title || '')
        .split(/\s+[•—–|-]\s+/)
        .map(function (p) {
          return p.replace(/[\/\\:*?"<>|]+/g, '-')   // characters a file name cannot hold
                  .replace(/^[\s.,-]+|[\s.,-]+$/g, '') // stray commas / dots at the ends
                  .replace(/\s+/g, '_');
        })
        .filter(function (p) { return p !== ''; });
      if (parts.length > 1 && /^gtms$/i.test(parts[parts.length - 1])) { parts.pop(); }
      return (parts.join('_') || 'GTMS_Invoice').slice(0, 150);
    }

    window.gtmsDownloadPdf = function () {
      var original = document.title;
      var restore = function () {
        document.title = original;
        window.removeEventListener('afterprint', restore);
      };
      window.addEventListener('afterprint', restore);
      document.title = pdfFileName(original);
      window.print();
    };
  })();
</script>
