    .pi-footer-banner {
      width: 100%;
      margin-top: auto;
      border-top: 1px solid #ba1b1f;
      padding: 9px 0 0 1.5%;
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-family: Arial, Helvetica, sans-serif;
      font-size: 11.5px;
      font-weight: 800;
      line-height: 1.35;
    }
    .pi-footer-banner ul {
      flex: 0 1 auto;
      min-width: 0;
      list-style: none;
    }
    .pi-footer-banner li {
      position: relative;
      padding-left: 18px;
      white-space: nowrap;
    }
    .pi-footer-banner li + li {
      margin-top: 4px;
    }
    .pi-footer-banner li::before {
      content: "";
      position: absolute;
      left: 0;
      top: 0;
      width: 13px;
      height: 1.35em;
      background: url("{{ asset('images/invoices/star_icon.png') }}") center / contain no-repeat;
      print-color-adjust: exact;
    }
    @media print {
      .pi-footer-banner {
        margin-top: 12px;
        break-inside: avoid;
      }
    }
