// Global variables
let currentPage = "dashboard";
let sidebarOpen = false;
let selectedPaymentMethod = "";
let depositAmount = 0;
let withdrawalAmount = 0;

// Initialize the application
document.addEventListener("DOMContentLoaded", function () {
  initializeChart();
  updateWithdrawalSummary();

  // Add event listeners
  document
    .getElementById("depositAmount")
    .addEventListener("input", updateDepositAmount);
  document
    .getElementById("withdrawalAmount")
    .addEventListener("input", updateWithdrawalAmount);
});

// Navigation functions
function showPage(pageId) {
  // Hide all pages
  const pages = document.querySelectorAll(".page");
  pages.forEach((page) => page.classList.remove("active"));

  // Show selected page
  document.getElementById(pageId).classList.add("active");

  // Update navigation
  const navItems = document.querySelectorAll(".nav-item");
  navItems.forEach((item) => item.classList.remove("active"));

  // Find and activate the corresponding nav item
  const activeNavItem = document.querySelector(
    `[onclick="showPage('${pageId}')"]`
  );
  if (activeNavItem) {
    activeNavItem.classList.add("active");
  }

  currentPage = pageId;

  // Close sidebar on mobile after navigation
  if (window.innerWidth <= 768) {
    toggleSidebar();
  }
}

function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("overlay");

  sidebarOpen = !sidebarOpen;

  if (sidebarOpen) {
    sidebar.classList.add("open");
    overlay.classList.add("show");
  } else {
    sidebar.classList.remove("open");
    overlay.classList.remove("show");
  }
}

// Chart initialization
function initializeChart() {
  const canvas = document.getElementById("portfolioChart");
  const ctx = canvas.getContext("2d");

  // Set canvas size
  const rect = canvas.getBoundingClientRect();
  canvas.width = rect.width * window.devicePixelRatio;
  canvas.height = rect.height * window.devicePixelRatio;
  ctx.scale(window.devicePixelRatio, window.devicePixelRatio);

  drawChart(ctx, rect.width, rect.height);

  // Redraw chart every 3 seconds with new data
  setInterval(() => {
    drawChart(ctx, rect.width, rect.height);
  }, 3000);

  // Redraw on window resize
  window.addEventListener("resize", () => {
    const newRect = canvas.getBoundingClientRect();
    canvas.width = newRect.width * window.devicePixelRatio;
    canvas.height = newRect.height * window.devicePixelRatio;
    ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
    drawChart(ctx, newRect.width, newRect.height);
  });
}

function drawChart(ctx, width, height) {
  // Clear canvas
  ctx.clearRect(0, 0, width, height);

  // Generate sample data points
  const dataPoints = [];
  const baseValue = 100;
  let currentValue = baseValue;

  for (let i = 0; i < 50; i++) {
    currentValue += (Math.random() - 0.5) * 10;
    dataPoints.push(Math.max(50, Math.min(150, currentValue)));
  }

  // Draw grid lines
  ctx.strokeStyle = "#e5e7eb";
  ctx.lineWidth = 1;

  for (let i = 0; i <= 10; i++) {
    const y = (height / 10) * i;
    ctx.beginPath();
    ctx.moveTo(0, y);
    ctx.lineTo(width, y);
    ctx.stroke();
  }

  // Draw chart line
  ctx.strokeStyle = "#3b82f6";
  ctx.lineWidth = 2;
  ctx.beginPath();

  dataPoints.forEach((point, index) => {
    const x = (width / (dataPoints.length - 1)) * index;
    const y = height - (point / 150) * height;

    if (index === 0) {
      ctx.moveTo(x, y);
    } else {
      ctx.lineTo(x, y);
    }
  });

  ctx.stroke();

  // Fill area under curve
  ctx.fillStyle = "rgba(59, 130, 246, 0.1)";
  ctx.lineTo(width, height);
  ctx.lineTo(0, height);
  ctx.closePath();
  ctx.fill();
}

// Deposit functions
function setAmount(amount) {
  document.getElementById("depositAmount").value = amount;
  depositAmount = amount;
}

function updateDepositAmount() {
  depositAmount =
    parseFloat(document.getElementById("depositAmount").value) || 0;
}

function selectPaymentMethod(method) {
  selectedPaymentMethod = method;

  // Remove selected class from all methods
  const methods = document.querySelectorAll(".payment-method");
  methods.forEach((m) => m.classList.remove("selected"));

  // Add selected class to clicked method
  event.target.closest(".payment-method").classList.add("selected");
}

function processDeposit() {
  if (!depositAmount || depositAmount < 1000) {
    alert("Please enter a valid amount (minimum ₦1,000)");
    return;
  }

  if (!selectedPaymentMethod) {
    alert("Please select a payment method");
    return;
  }

  // Simulate payment processing
  alert(
    `Processing deposit of ₦${depositAmount.toLocaleString()} via ${selectedPaymentMethod}...`
  );

  // In a real application, you would integrate with payment gateway here
  // For example: Paystack, Flutterwave, etc.
}

// Withdrawal functions
function updateWithdrawalAmount() {
  withdrawalAmount =
    parseFloat(document.getElementById("withdrawalAmount").value) || 0;
  updateWithdrawalSummary();
}

function updateWithdrawalSummary() {
  const summaryAmount = document.getElementById("withdrawalSummaryAmount");
  const receiveAmount = document.getElementById("withdrawalReceiveAmount");

  if (summaryAmount) {
    summaryAmount.textContent = `₦${withdrawalAmount.toLocaleString()}`;
  }

  if (receiveAmount) {
    const fee = 100;
    const finalAmount = Math.max(0, withdrawalAmount - fee);
    receiveAmount.textContent = `₦${finalAmount.toLocaleString()}`;
  }
}

function processWithdrawal() {
  const bankName = document.getElementById("bankName").value;
  const accountNumber = document.getElementById("accountNumber").value;
  const accountName = document.getElementById("accountName").value;

  if (!withdrawalAmount || withdrawalAmount < 1000) {
    alert("Please enter a valid amount (minimum ₦1,000)");
    return;
  }

  if (!bankName || !accountNumber || !accountName) {
    alert("Please fill in all bank details");
    return;
  }

  if (accountNumber.length !== 10) {
    alert("Please enter a valid 10-digit account number");
    return;
  }

  // Simulate withdrawal processing
  alert(
    `Processing withdrawal of ₦${withdrawalAmount.toLocaleString()} to ${bankName} - ${accountNumber}...`
  );

  // In a real application, you would process the withdrawal here
}

// Referral functions
function copyReferralCode() {
  const referralCode = document.getElementById("referralCode");
  referralCode.select();
  document.execCommand("copy");

  // Show feedback
  const button = event.target;
  const originalText = button.textContent;
  button.textContent = "✓";

  setTimeout(() => {
    button.textContent = originalText;
  }, 2000);

  alert("Referral code copied to clipboard!");
}

function copyReferralLink() {
  const referralLink = document.getElementById("referralLink");
  referralLink.select();
  document.execCommand("copy");

  // Show feedback
  const button = event.target;
  const originalText = button.textContent;
  button.textContent = "✓";

  setTimeout(() => {
    button.textContent = originalText;
  }, 2000);

  alert("Referral link copied to clipboard!");
}

// History functions
function showHistoryTab(tabType) {
  // Update tab buttons
  const tabButtons = document.querySelectorAll(".history-tabs .tab-btn");
  tabButtons.forEach((btn) => btn.classList.remove("active"));
  event.target.classList.add("active");

  // Update content based on tab type
  const content = document.querySelector(".history-content");
  const emptyStates = {
    all: {
      icon: "📋",
      title: "No transactions yet",
      description: "Your transaction history will appear here",
    },
    deposits: {
      icon: "💰",
      title: "No deposits yet",
      description: "Your deposit history will appear here",
    },
    withdrawals: {
      icon: "🏦",
      title: "No withdrawals yet",
      description: "Your withdrawal history will appear here",
    },
    earnings: {
      icon: "📈",
      title: "No earnings yet",
      description: "Your earnings history will appear here",
    },
    tasks: {
      icon: "✅",
      title: "No completed tasks",
      description: "Your completed tasks will appear here",
    },
  };

  const state = emptyStates[tabType];
  content.innerHTML = `
        <div class="empty-state">
            <div class="empty-icon">${state.icon}</div>
            <p>${state.title}</p>
            <small>${state.description}</small>
        </div>
    `;
}

// Profile functions
function showProfileTab(tabType) {
  // Update tab buttons
  const tabButtons = document.querySelectorAll(".profile-tabs .tab-btn");
  tabButtons.forEach((btn) => btn.classList.remove("active"));
  event.target.classList.add("active");

  // Hide all tab contents
  const tabContents = document.querySelectorAll(".tab-content");
  tabContents.forEach((content) => content.classList.remove("active"));

  // Show selected tab content
  document.getElementById(`${tabType}-tab`).classList.add("active");
}

// Utility functions
function formatCurrency(amount) {
  return new Intl.NumberFormat("en-NG", {
    style: "currency",
    currency: "NGN",
  }).format(amount);
}

function formatDate(date) {
  return new Intl.DateTimeFormat("en-NG", {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(date);
}

// Simulate real-time updates (in a real app, this would come from WebSocket or API polling)
function simulateRealTimeUpdates() {
  // This function would update balances, notifications, etc. in real-time
  // For now, it's just a placeholder for future backend integration
}

// API integration functions (for backend connection)
const API_BASE_URL = "https://your-backend-api.com/api";

async function apiCall(endpoint, method = "GET", data = null) {
  const options = {
    method,
    headers: {
      "Content-Type": "application/json",
      Authorization: `Bearer ${localStorage.getItem("authToken")}`,
    },
  };

  if (data) {
    options.body = JSON.stringify(data);
  }

  try {
    const response = await fetch(`${API_BASE_URL}${endpoint}`, options);

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    return await response.json();
  } catch (error) {
    console.error("API call failed:", error);
    throw error;
  }
}

// Example API functions for backend integration
async function getUserBalance() {
  try {
    const response = await apiCall("/user/balance");
    return response.balance;
  } catch (error) {
    console.error("Failed to fetch balance:", error);
    return 0;
  }
}

async function createDeposit(amount, paymentMethod) {
  try {
    const response = await apiCall("/deposits", "POST", {
      amount,
      payment_method: paymentMethod,
    });
    return response;
  } catch (error) {
    console.error("Failed to create deposit:", error);
    throw error;
  }
}

async function createWithdrawal(amount, bankDetails) {
  try {
    const response = await apiCall("/withdrawals", "POST", {
      amount,
      bank_details: bankDetails,
    });
    return response;
  } catch (error) {
    console.error("Failed to create withdrawal:", error);
    throw error;
  }
}

async function getTransactionHistory(type = "all", limit = 50) {
  try {
    const response = await apiCall(`/transactions?type=${type}&limit=${limit}`);
    return response.transactions;
  } catch (error) {
    console.error("Failed to fetch transaction history:", error);
    return [];
  }
}

async function getTasks() {
  try {
    const response = await apiCall("/tasks");
    return response.tasks;
  } catch (error) {
    console.error("Failed to fetch tasks:", error);
    return [];
  }
}

async function completeTask(taskId) {
  try {
    const response = await apiCall(`/tasks/${taskId}/complete`, "POST");
    return response;
  } catch (error) {
    console.error("Failed to complete task:", error);
    throw error;
  }
}

// Initialize app when DOM is loaded
document.addEventListener("DOMContentLoaded", function () {
  console.log("InvestPro Investment Platform Loaded");

  // You can add initialization code here
  // For example: load user data, check authentication, etc.
});
