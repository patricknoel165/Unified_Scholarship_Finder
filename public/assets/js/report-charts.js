(function () {
  const sources = document.querySelectorAll("script[data-report-chart-data]");

  if (!sources.length || typeof Chart === "undefined") {
    return;
  }

  const formatNumber = new Intl.NumberFormat();
  const gridColor = "rgba(212, 212, 216, 0.65)";
  const tickColor = "#52525b";

  Chart.defaults.font.family =
    'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
  Chart.defaults.color = tickColor;

  sources.forEach((source) => {
    let config;

    try {
      config = JSON.parse(source.textContent || "{}");
    } catch (error) {
      return;
    }

    const canvas = document.getElementById(config.canvasId);
    const values = Array.isArray(config.values)
      ? config.values.map((value) => Number(value) || 0)
      : [];
    const labels = Array.isArray(config.labels) ? config.labels : [];
    const total = values.reduce((sum, value) => sum + value, 0);

    if (!canvas || !values.length || total <= 0) {
      return;
    }

    const palette = Array.isArray(config.colors) && config.colors.length
      ? config.colors
      : ["#0f766e", "#0891b2", "#d97706", "#e11d48", "#52525b"];
    const colors = values.map((_, index) => palette[index % palette.length]);
    const isDoughnut = config.type === "doughnut";
    const isHorizontal = config.type === "horizontalBar";

    const scales = isDoughnut
      ? {}
      : {
          x: {
            beginAtZero: true,
            grid: {
              color: isHorizontal ? gridColor : "transparent",
              drawBorder: false,
            },
            ticks: {
              color: tickColor,
              precision: 0,
            },
          },
          y: {
            beginAtZero: !isHorizontal,
            grid: {
              color: isHorizontal ? "transparent" : gridColor,
              drawBorder: false,
            },
            ticks: {
              color: tickColor,
              precision: 0,
              autoSkip: !isHorizontal,
            },
          },
        };

    new Chart(canvas, {
      type: isDoughnut ? "doughnut" : "bar",
      data: {
        labels,
        datasets: [
          {
            label: config.datasetLabel || "Total",
            data: values,
            backgroundColor: colors,
            borderColor: isDoughnut ? "#ffffff" : colors,
            borderWidth: isDoughnut ? 3 : 0,
            borderRadius: isDoughnut ? 0 : 6,
            maxBarThickness: 28,
            hoverOffset: isDoughnut ? 6 : 0,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: isHorizontal ? "y" : "x",
        cutout: isDoughnut ? "68%" : undefined,
        layout: {
          padding: isDoughnut ? 8 : 0,
        },
        plugins: {
          legend: {
            display: isDoughnut,
            position: "bottom",
            labels: {
              boxWidth: 8,
              boxHeight: 8,
              usePointStyle: true,
              padding: 16,
              font: {
                weight: "700",
              },
            },
          },
          tooltip: {
            backgroundColor: "#09090b",
            titleColor: "#fafafa",
            bodyColor: "#fafafa",
            borderColor: "#27272a",
            borderWidth: 1,
            padding: 12,
            cornerRadius: 8,
            callbacks: {
              label: function (context) {
                const value = Number(context.parsed.y ?? context.parsed.x ?? context.raw ?? 0);
                const percent = total > 0 ? Math.round((value / total) * 100) : 0;
                return " " + formatNumber.format(value) + " (" + percent + "%)";
              },
            },
          },
        },
        scales,
      },
    });
  });
})();
