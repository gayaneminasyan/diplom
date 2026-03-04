// Frontend interactivity: charts, analytics, and AI assistant chat

document.addEventListener('DOMContentLoaded', () => {
  initCharts();
  initAssistant();
  loadAnalyticsTables();
});

function initCharts() {
  const incomeExpenseCanvas = document.getElementById('incomeExpenseChart');
  const allocationCanvas = document.getElementById('allocationChart');

  if (!incomeExpenseCanvas || !allocationCanvas || typeof Chart === 'undefined') {
    return;
  }

  fetch('services/analytics_api.php')
    .then((res) => res.json())
    .then((data) => {
      const incomeExpense = data.income_expense;
      const allocation = data.allocation;

      new Chart(incomeExpenseCanvas.getContext('2d'), {
        type: 'line',
        data: {
          labels: incomeExpense.labels,
          datasets: [
            {
              label: 'Income',
              data: incomeExpense.income,
              borderColor: '#22c55e',
              backgroundColor: 'rgba(34,197,94,0.15)',
              tension: 0.35,
              fill: true,
            },
            {
              label: 'Expenses',
              data: incomeExpense.expenses,
              borderColor: '#f97316',
              backgroundColor: 'rgba(249,115,22,0.18)',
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

      new Chart(allocationCanvas.getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: allocation.labels,
          datasets: [
            {
              data: allocation.values,
              backgroundColor: ['#22c55e', '#38bdf8', '#6366f1', '#f97316', '#e5e7eb'],
            },
          ],
        },
        options: {
          plugins: {
            legend: {
              position: 'bottom',
              labels: { color: '#9ca3af' },
            },
          },
        },
      });
    })
    .catch(() => {
      // Silent fail for charts if API not reachable
    });
}

function loadAnalyticsTables() {
  fetch('services/analytics_api.php')
    .then((res) => res.json())
    .then((data) => {
      const tbodyTx = document.querySelector('#recentTransactionsTable tbody');
      const tbodyEmi = document.querySelector('#emiTable tbody');
      if (!tbodyTx || !tbodyEmi) return;

      tbodyTx.innerHTML = '';
      data.recent_transactions.forEach((tx) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${escapeHtml(tx.date)}</td>
          <td>${escapeHtml(tx.category)}</td>
          <td>${escapeHtml(tx.description)}</td>
          <td style="color:${tx.amount < 0 ? '#f97373' : '#4ade80'};">
            ${tx.amount < 0 ? '-' : '+'}$${Math.abs(tx.amount).toFixed(2)}
          </td>
        `;
        tbodyTx.appendChild(tr);
      });

      tbodyEmi.innerHTML = '';
      data.upcoming_emis.forEach((emi) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${escapeHtml(emi.product)}</td>
          <td>${escapeHtml(emi.next_due)}</td>
          <td>$${emi.amount.toFixed(2)}</td>
          <td><span class="status-pill ${emi.status_class}">${escapeHtml(emi.status)}</span></td>
        `;
        tbodyEmi.appendChild(tr);
      });
    })
    .catch(() => {
      // ignore errors for now
    });
}

function initAssistant() {
  const panel = document.getElementById('assistantPanel');
  const toggle = document.getElementById('assistantToggle');
  const closeBtn = document.getElementById('assistantClose');
  const form = document.getElementById('assistantForm');
  const input = document.getElementById('assistantInput');
  const messages = document.getElementById('assistantMessages');

  if (!panel || !toggle || !closeBtn || !form || !input || !messages) {
    return;
  }

  toggle.style.display = 'flex';

  toggle.addEventListener('click', () => {
    panel.style.display = 'flex';
    toggle.style.display = 'none';
    input.focus();
  });

  closeBtn.addEventListener('click', () => {
    panel.style.display = 'none';
    toggle.style.display = 'flex';
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;

    appendAssistantMessage(text, 'user', messages);
    input.value = '';

    fetch('services/assistant_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: text }),
    })
      .then((res) => res.json())
      .then((data) => {
        appendAssistantMessage(data.reply, 'bot', messages);
      })
      .catch(() => {
        appendAssistantMessage(
          'Sorry, I could not process that right now. Please try again in a moment.',
          'bot',
          messages
        );
      });
  });
}

function appendAssistantMessage(text, type, container) {
  const div = document.createElement('div');
  div.className = `assistant-message ${type}`;
  div.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');
  container.appendChild(div);
  container.scrollTop = container.scrollHeight;
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

