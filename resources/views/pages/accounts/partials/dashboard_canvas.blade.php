<style>
    :is(.quotation-page, .accounts-dashboard) {
        --accounts-surface: rgba(255, 255, 255, .62);
        --accounts-edge: rgba(255, 255, 255, .75);
        --accounts-shadow: 0 10px 30px -12px rgba(30, 41, 99, .14), inset 0 1px rgba(255, 255, 255, .85);
        --accounts-row: rgba(255, 255, 255, .55);
        --accounts-row-hover: #edf4ff;
        background:
            radial-gradient(40rem 26rem at 8% -4%, rgba(59, 130, 246, .13), transparent 60%),
            radial-gradient(34rem 24rem at 96% 6%, rgba(139, 92, 246, .11), transparent 60%),
            radial-gradient(38rem 28rem at 60% 62%, rgba(20, 184, 166, .08), transparent 60%),
            radial-gradient(30rem 22rem at 0% 100%, rgba(245, 158, 11, .07), transparent 60%);
        background-attachment: fixed;
    }

    body[data-theme-version="dark"] :is(.quotation-page, .accounts-dashboard) {
        --accounts-surface: rgba(32, 32, 32, .84);
        --accounts-edge: rgba(255, 255, 255, .1);
        --accounts-shadow: 0 10px 30px -12px rgba(0, 0, 0, .42);
        --accounts-row: rgba(255, 255, 255, .035);
        --accounts-row-hover: rgba(96, 165, 250, .12);
    }
</style>
