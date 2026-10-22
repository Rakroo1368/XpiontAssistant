(function () {
  "use strict";

  function initAnalyticsCharts() {
    if (typeof Chart === "undefined") {
      console.error("Link_Analytics: Chart.js بارگذاری نشده است.");

      return;
    }

    const data = window.linkAnalyticsData || {};

    const trend = Array.isArray(data.trend) ? data.trend : [];

    const targets = Array.isArray(data.targetsBreakdown)
      ? data.targetsBreakdown
      : [];

    const devices = Array.isArray(data.devices) ? data.devices : [];

    const operatingSystems = Array.isArray(data.operatingSystems)
      ? data.operatingSystems
      : [];

    const browsers = Array.isArray(data.browsers) ? data.browsers : [];

    const countries = Array.isArray(data.countries) ? data.countries : [];

    const colors = [
      "#3b82f6",
      "#10b981",
      "#f59e0b",
      "#ef4444",

      "#8b5cf6",
      "#06b6d4",
      "#ec4899",
      "#64748b",
    ];

    function getCanvasCtx(id) {
      const canvas = document.getElementById(id);

      if (!canvas) return null;

      return canvas.getContext ? canvas.getContext("2d") : null;
    }

    function showEmptyMessage(canvasId, msg) {
      const canvas = document.getElementById(canvasId);

      if (canvas && canvas.parentElement) {
        canvas.parentElement.innerHTML =
          '<div class="d-flex align-items-center justify-content-center h-100 text-muted small py-4">' +
          msg +
          "</div>";
      }
    }

    // ۱. رسم نمودارهای دونات و پای

    function renderPieOrDoughnut(canvasId, type, items) {
      try {
        if (!items || items.length === 0) {
          showEmptyMessage(canvasId, "داده‌ای ثبت نشده");

          return;
        }

        const ctx = getCanvasCtx(canvasId);

        if (!ctx) return;

        new Chart(ctx, {
          type: type,

          data: {
            labels: items.map(function (item) {
              return item.label || "نامشخص";
            }),

            datasets: [
              {
                data: items.map(function (item) {
                  return Number(item.click_count || 0);
                }),

                backgroundColor: colors,

                borderWidth: 1,
              },
            ],
          },

          options: {
            responsive: true,

            maintainAspectRatio: false,

            plugins: {
              legend: {
                position: "bottom",

                rtl: true,

                labels: { boxWidth: 10, font: { size: 11 } },
              },
            },
          },
        });
      } catch (err) {
        console.error("Error rendering chart [" + canvasId + "]:", err);
      }
    }

    // ۲. سیر زمانی کلیک‌ها (Line Chart)

    (function renderTrend() {
      try {
        const ctx = getCanvasCtx("clicksTrendChart");

        if (!ctx) return;

        if (trend.length === 0) {
          showEmptyMessage(
            "clicksTrendChart",
            "داده‌ای برای بازه زمانی ثبت نشده",
          );

          return;
        }

        new Chart(ctx, {
          type: "line",

          data: {
            labels: trend.map(function (item) {
              return item.click_date;
            }),

            datasets: [
              {
                label: "تعداد کلیک",

                data: trend.map(function (item) {
                  return Number(item.click_count || 0);
                }),

                borderColor: "#3b82f6",

                backgroundColor: "rgba(59, 130, 246, 0.12)",

                tension: 0.3,

                fill: true,

                borderWidth: 2,

                pointRadius: 4,

                pointHoverRadius: 6,
              },
            ],
          },

          options: {
            responsive: true,

            maintainAspectRatio: false,

            legend: { display: false },

            plugins: {
              legend: { display: false },
            },

            scales: {
              y: {
                beginAtZero: true,

                ticks: {
                  precision: 0,
                },
              },
            },
          },
        });
      } catch (err) {
        console.error("Error rendering clicksTrendChart:", err);
      }
    })();

    // ۳. تفکیک محل‌های انتشار (Bar Chart)

    (function renderTargets() {
      try {
        const ctx = getCanvasCtx("publishTargetsChart");

        if (!ctx) return;

        if (targets.length === 0) {
          showEmptyMessage(
            "publishTargetsChart",
            "داده‌ای برای محل انتشار ثبت نشده",
          );

          return;
        }

        new Chart(ctx, {
          type: "bar",

          data: {
            labels: targets.map(function (item) {
              return item.label || "نامشخص";
            }),

            datasets: [
              {
                label: "تعداد کلیک",

                data: targets.map(function (item) {
                  return Number(item.click_count || 0);
                }),

                backgroundColor: "#10b981",

                borderRadius: 4,
              },
            ],
          },

          options: {
            responsive: true,

            maintainAspectRatio: false,

            legend: { display: false },

            plugins: {
              legend: { display: false },
            },
scales: {
    y: {
        beginAtZero: true,
        ticks: {
            precision: 0
        }
    }
},
          },
        });
      } catch (err) {
        console.error("Error rendering publishTargetsChart:", err);
      }
    })();

    // ۴. اجرای ۴ چارت پای و دونات

    renderPieOrDoughnut("countryChart", "doughnut", countries);

    renderPieOrDoughnut("deviceChart", "doughnut", devices);

    renderPieOrDoughnut("osChart", "pie", operatingSystems);

    renderPieOrDoughnut("browserChart", "pie", browsers);
  }

  // اطمینان از اجرا حتی در صورت گذشته بودن زمان DOMContentLoaded

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAnalyticsCharts);
  } else {
    initAnalyticsCharts();
  }
})();
