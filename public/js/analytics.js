document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;

  fetch('services/analytics_api.php')
    .then((res) => res.json())
    .then((data) => {
      const categoryCanvas = document.getElementById('categoryChart');
      const burnCanvas = document.getElementById('burnChart');
      if (!categoryCanvas || !burnCanvas) return;

      // Build category summary from recent transactions
      const categoryTotals = {};
      data.recent_transactions.forEach((tx) => {
        const cat = tx.category || 'Other';
        if (!categoryTotals[cat]) categoryTotals[cat] = 0;
        if (tx.amount < 0) {
          categoryTotals[cat] += -tx.amount;
        }
      });

      const labels = Object.keys(categoryTotals);
      const values = Object.values(categoryTotals);

      new Chart(categoryCanvas.getContext('2d'), {
        type: 'bar',
        data: {
          labels,
          datasets: [
            {
              label: 'Expenses (USD)',
              data: values,
              backgroundColor: '#f97316',
            },
          ],
        },
        options: {
          plugins: {
            legend: { labels: { color: '#9ca3af' } },
          },
          scales: {
            x: {
              ticks: { color: '#6b7280' },
              grid: { color: 'rgba(31,41,55,0.6)' },
            },
            y: {
              ticks: { color: '#6b7280' },
              grid: { color: 'rgba(31,41,55,0.6)' },
            },
          },
        },
      });

      // Burn vs savings from income/expense
      const burnLabels = data.income_expense.labels;
      const burn = data.income_expense.expenses;
      const savings = data.income_expense.income.map((inc, idx) =>
        Math.max(inc - (burn[idx] || 0), 0)
      );

      new Chart(burnCanvas.getContext('2d'), {
        type: 'line',
        data: {
          labels: burnLabels,
          datasets: [
            {
              label: 'Burn (expenses)',
              data: burn,
              borderColor: '#f97316',
              backgroundColor: 'rgba(249,115,22,0.18)',
              tension: 0.35,
              fill: true,
            },
            {
              label: 'Savings',
              data: savings,
              borderColor: '#22c55e',
              backgroundColor: 'rgba(34,197,94,0.15)',
              tension: 0.35,
              fill: true,
            },
          ],
        },
        options: {
          plugins: {
            legend: { labels: { color: '#9ca3af' } },
          },
          scales: {
            x: {
              ticks: { color: '#6b7280' },
              grid: { color: 'rgba(31,41,55,0.6)' },
            },
            y: {
              ticks: { color: '#6b7280' },
              grid: { color: 'rgba(31,41,55,0.6)' },
            },
          },
        },
      });
    })
    .catch(() => {
      // ignore errors
    });
});

