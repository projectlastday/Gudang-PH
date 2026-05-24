window.initDashboardChart = function (root = document) {
    const scope = root && typeof root.querySelector === "function" ? root : document;
    const byId = (id) => scope.querySelector(`#${id}`) || document.getElementById(id);

    const svg = byId("dashboard-dana-chart");
    const modeSelect = byId("dashboard-chart-mode-select");
    const periodLabel = byId("dashboard-chart-period-label");
    const periodSelect = byId("dashboard-chart-period-select");
    const modeLabel = byId("dashboard-chart-mode-label");
    const axisLabel = byId("dashboard-chart-axis-label");
    const summaryLabel = byId("dashboard-chart-summary-label");
    const summaryTotal = byId("dashboard-chart-summary-total");
    const tooltip = byId("dashboard-chart-tooltip");
    const tooltipLabel = byId("dashboard-chart-tooltip-label");
    const tooltipTotal = byId("dashboard-chart-tooltip-total");

    if (
        !svg ||
        !modeSelect ||
        !periodLabel ||
        !periodSelect ||
        !modeLabel ||
        !axisLabel ||
        !summaryLabel ||
        !summaryTotal ||
        !tooltip ||
        !tooltipLabel ||
        !tooltipTotal
    ) {
        return;
    }

    if (svg.dataset.chartReady === "true") {
        return;
    }
    svg.dataset.chartReady = "true";

    let payload;
    try {
        payload = JSON.parse(svg.dataset.chartPayload || "null");
    } catch (e) {
        console.error("Dashboard chart data is invalid JSON", e);
        return;
    }

    if (!payload) {
        return;
    }

    let activeMode = payload.mode_aktif || "tahunan";
    let activeYear = Number(payload.tahun_aktif || new Date().getFullYear());
    let activeMonth = Number(payload.bulan_aktif || 1);
    const width = 900;
    const height = 300;
    const padding = { top: 16, right: 18, bottom: 42, left: 18 };
    const chartHeight = height - padding.top - padding.bottom;
    const chartWidth = width - padding.left - padding.right;
    const formatRupiah = (value) =>
        `Rp ${Number(value || 0).toLocaleString("id-ID")}`;

    const getYearData = () =>
        payload.data_per_tahun?.[activeYear] ?? {
            total_tahun: 0,
            series_tahunan: [],
            series_bulanan: {},
        };

    const syncPeriodOptions = () => {
        if (activeMode === "bulanan") {
            const yearData = getYearData();
            const bulanTersedia = yearData.bulan_tersedia || [];

            periodLabel.textContent = "Pilih Bulan";

            if (!bulanTersedia.includes(activeMonth)) {
                activeMonth = bulanTersedia[0] || 1;
            }

            periodSelect.innerHTML = bulanTersedia
                .map((bulanNumber) => {
                    const selected =
                        Number(bulanNumber) === activeMonth ? "selected" : "";
                    const bulanLabel =
                        (payload.labels_bulan || [])[bulanNumber - 1] ||
                        bulanNumber;
                    return `<option value="${bulanNumber}" ${selected}>${bulanLabel}</option>`;
                })
                .join("");
        } else {
            periodLabel.textContent = "Pilih Tahun";
            periodSelect.innerHTML = (payload.tahun_list || [])
                .map((tahun) => {
                    const selected =
                        Number(tahun) === activeYear ? "selected" : "";
                    return `<option value="${tahun}" ${selected}>${tahun}</option>`;
                })
                .join("");
        }
    };

    const getSeries = () => {
        const yearData = getYearData();

        if (activeMode === "bulanan") {
            return yearData.series_bulanan?.[activeMonth] ?? [];
        }

        return yearData.series_tahunan ?? [];
    };

    const updateSummary = (series) => {
        const total = series.reduce(
            (sum, item) => sum + Number(item.total || 0),
            0,
        );

        if (activeMode === "bulanan") {
            const bulanLabel = payload.labels_bulan?.[activeMonth - 1] ?? "-";
            summaryLabel.textContent = `${bulanLabel} ${activeYear}`;
            axisLabel.textContent = "Grafik dana pembelian per hari";
            modeLabel.textContent = "Bulanan";
        } else {
            summaryLabel.textContent = `Tahun ${activeYear}`;
            axisLabel.textContent = "Grafik dana pembelian per bulan";
            modeLabel.textContent = "Tahunan";
        }

        summaryTotal.textContent = formatRupiah(total);
    };

    const showTooltip = (event, item) => {
        tooltipLabel.textContent = item.full_label;
        tooltipTotal.textContent = formatRupiah(item.total);
        tooltip.classList.remove("hidden");

        tooltip.style.position = "fixed";
        tooltip.style.maxWidth = "min(220px, calc(100vw - 24px))";
        tooltip.style.whiteSpace = "normal";

        const tooltipWidth = tooltip.offsetWidth || 180;
        const tooltipHeight = tooltip.offsetHeight || 70;
        const gap = 14;
        const viewportPadding = 12;

        let left = event.clientX + gap;
        if (left + tooltipWidth + viewportPadding > window.innerWidth) {
            left = event.clientX - tooltipWidth - gap;
        }
        left = Math.max(viewportPadding, Math.min(left, window.innerWidth - tooltipWidth - viewportPadding));

        let top = event.clientY - tooltipHeight - gap;
        if (top < viewportPadding) {
            top = event.clientY + gap;
        }
        top = Math.max(viewportPadding, Math.min(top, window.innerHeight - tooltipHeight - viewportPadding));

        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${top}px`;
    };

    const render = () => {
        tooltip.classList.add("hidden");

        modeSelect.value = activeMode;
        syncPeriodOptions();

        const series = getSeries();
        const maxValue = Math.max(
            ...series.map((item) => Number(item.total || 0)),
            1,
        );
        const step = chartWidth / Math.max(series.length, 1);
        const getY = (value) =>
            padding.top +
            chartHeight -
            (Number(value || 0) / maxValue) * chartHeight;

        updateSummary(series);

        const gridLines = [0, 0.25, 0.5, 0.75, 1]
            .map((ratio) => {
                const y = padding.top + chartHeight * ratio;
                return `<line x1="${padding.left}" y1="${y}" x2="${width - padding.right}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="4 6" />`;
            })
            .join("");

        const labels = series
            .map((item, index) => {
                const x = padding.left + step * index + step / 2;
                const size = activeMode === "bulanan" ? 10 : 12;
                return `<text x="${x}" y="${height - 14}" text-anchor="middle" font-size="${size}" font-weight="600" fill="#94a3b8">${item.label}</text>`;
            })
            .join("");

        const chartMarkup = series
            .map((item, index) => {
                const barWidth = Math.max(
                    step - (activeMode === "bulanan" ? 6 : 18),
                    activeMode === "bulanan" ? 8 : 18,
                );
                const x = padding.left + step * index + (step - barWidth) / 2;
                const y = getY(item.total);
                const barHeight = height - padding.bottom - y;
                return `<g data-chart-hover="${index}" class="cursor-pointer"><rect x="${x}" y="${y}" width="${barWidth}" height="${Math.max(barHeight, 4)}" rx="${activeMode === "bulanan" ? 6 : 10}" fill="#E8711A" /><title>${item.full_label}: ${formatRupiah(item.total)}</title></g>`;
            })
            .join("");

        svg.innerHTML = `${gridLines}${chartMarkup}${labels}`;

        svg.querySelectorAll("[data-chart-hover]").forEach((node) => {
            const index = Number(node.getAttribute("data-chart-hover"));
            const item = series[index];

            node.addEventListener("mousemove", (event) => showTooltip(event, item));
            node.addEventListener("mouseenter", (event) => showTooltip(event, item));
            node.addEventListener("mouseleave", () => {
                tooltip.classList.add("hidden");
            });
        });
    };

    modeSelect.addEventListener("change", () => {
        activeMode = modeSelect.value || "tahunan";
        render();
    });

    periodSelect.addEventListener("change", () => {
        if (activeMode === "bulanan") {
            activeMonth = Number(periodSelect.value || 1);
        } else {
            activeYear = Number(periodSelect.value || activeYear);
        }
        render();
    });

    render();
};
