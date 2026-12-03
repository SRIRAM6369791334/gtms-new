    .pi-footer-banner {
      width: 100%;
      margin-top: auto;
      border-top: 1px solid #ba1b1f;
      padding: 7px 0 0 3%;
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-family: Arial, Helvetica, sans-serif;
      font-size: 10px;
      font-weight: 800;
      line-height: 1.3;
    }
    .pi-footer-banner ul {
      flex: 0 1 auto;
      min-width: 0;
      list-style: none;
    }
    .pi-footer-banner li {
      position: relative;
      padding-left: 15px;
    }
    .pi-footer-banner li + li {
      margin-top: 2px;
    }
    .pi-footer-banner li::before {
      content: "";
      position: absolute;
      left: 0;
      top: 0;
      width: 12px;
      height: 1.3em;
      background: url("{{ asset('images/invoices/star_icon.png') }}") center / contain no-repeat;
      print-color-adjust: exact;
    }
    @media print {
      .pi-footer-banner {
        margin-top: 12px;
        break-inside: avoid;
      }
    }
