/**
 * ========================================
 * JAVASCRIPT PRINCIPAL - YGG Platform
 * ========================================
 * Logique générale et utilitaires JavaScript
 */

// ========== UTILITAIRES DE BASE ==========

/**
 * Afficher une notification
 * @param {string} message - Message à afficher
 * @param {string} type - Type de notification (success, error, warning, info)
 * @param {number} duration - Durée d'affichage en ms (défaut: 3000)
 */
function showNotification(message, type = 'info', duration = 3000) {
    const notification = document.getElementById('notification');
    if (!notification) return;

    notification.textContent = message;
    notification.className = `notification ${type}`;
    notification.style.display = 'block';

    // Masquer après la durée spécifiée
    setTimeout(() => {
        notification.style.display = 'none';
    }, duration);
}

/**
 * Valider une adresse email
 * @param {string} email - Email à valider
 * @return {boolean} - true si valide
 */
function validateEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

/**
 * Valider la complexité d'un mot de passe
 * @param {string} password - Mot de passe
 * @return {boolean} - true si suffisamment fort
 */
function validatePassword(password) {
    // Au moins 8 caractères
    if (password.length < 8) return false;
    
    // Au moins une majuscule
    if (!/[A-Z]/.test(password)) return false;
    
    // Au moins une minuscule
    if (!/[a-z]/.test(password)) return false;
    
    // Au moins un chiffre
    if (!/[0-9]/.test(password)) return false;
    
    return true;
}

/**
 * Formater une durée en secondes en format HH:MM:SS
 * @param {number} seconds - Secondes
 * @return {string} - Format HH:MM:SS
 */
function formatTime(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;

    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

/**
 * Formater une date
 * @param {string|Date} date - Date à formater
 * @return {string} - Date formatée
 */
function formatDate(date) {
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    
    return `${day}/${month}/${year}`;
}

/**
 * Obtenir les paramètres GET de l'URL
 * @param {string} param - Paramètre à récupérer
 * @return {string|null} - Valeur du paramètre
 */
function getUrlParam(param) {
    const params = new URLSearchParams(window.location.search);
    return params.get(param);
}

/**
 * Copier un texte dans le presse-papiers
 * @param {string} text - Texte à copier
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copié!', 'success', 2000);
    }).catch(() => {
        showNotification('Erreur lors de la copie', 'error');
    });
}

// ========== GESTION DU THÈME ==========

/**
 * Changer le thème (clair/sombre)
 * @param {string} theme - Thème à appliquer (light, dark, auto)
 */
function changeTheme(theme) {
    const html = document.documentElement;
    
    if (theme === 'dark') {
        html.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
    } else if (theme === 'light') {
        html.classList.remove('dark-mode');
        localStorage.setItem('theme', 'light');
    } else {
        // Mode automatique
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (prefersDark) {
            html.classList.add('dark-mode');
        } else {
            html.classList.remove('dark-mode');
        }
        localStorage.setItem('theme', 'auto');
    }

    // Mettre à jour les sélecteurs
    if (document.getElementById('theme')) {
        document.getElementById('theme').value = theme;
    }
    if (document.getElementById('modalTheme')) {
        document.getElementById('modalTheme').value = theme;
    }
}

/**
 * Initialiser le thème au chargement
 */
function initTheme() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    changeTheme(savedTheme);

    // Écouter les changements de préférence système
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (localStorage.getItem('theme') === 'auto') {
            changeTheme('auto');
        }
    });
}

// ========== NAVIGATION ET PAGES ==========

/**
 * Naviguer vers une page
 * @param {string} action - Action/page
 */
function navigateTo(action) {
    window.location.href = `?action=${action}`;
}

/**
 * Changer d'onglet
 * @param {string} tabName - Nom de l'onglet
 */
function switchTab(tabName) {
    // Masquer tous les onglets
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.classList.remove('active'));

    // Désactiver tous les boutons de navigation
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => item.classList.remove('active'));

    // Afficher l'onglet actif
    const activeTab = document.getElementById(tabName + 'Tab');
    if (activeTab) {
        activeTab.classList.add('active');
    }

    // Activer le bouton correspondant
    event.target.classList.add('active');

    // Sauvegarder l'onglet actif
    sessionStorage.setItem('activeTab', tabName);
}

/**
 * Charger l'onglet sauvegardé
 */
function loadActiveTab() {
    const activeTab = sessionStorage.getItem('activeTab') || 'overview';
    const button = document.querySelector(`button[onclick="switchTab('${activeTab}')"]`);
    if (button) {
        button.click();
    }
}

// ========== REQUÊTES AJAX ==========

/**
 * Effectuer une requête AJAX
 * @param {string} action - Action PHP
 * @param {Object} data - Données à envoyer
 * @param {string} method - Méthode HTTP (GET, POST)
 * @return {Promise} - Promise avec la réponse
 */
async function makeRequest(action, data = {}, method = 'POST') {
    try {
        const formData = new FormData();
        
        // Ajouter l'action
        formData.append('action', action);

        // Ajouter les données
        for (const key in data) {
            if (data[key] instanceof File) {
                formData.append(key, data[key]);
            } else {
                formData.append(key, data[key]);
            }
        }

        const response = await fetch(`?action=${action}`, {
            method: method,
            body: method === 'POST' ? formData : undefined
        });

        const result = await response.json();
        return result;

    } catch (error) {
        console.error('Erreur AJAX:', error);
        showNotification('Erreur réseau', 'error');
        return { success: false };
    }
}

// ========== MODALES ==========

/**
 * Ouvrir une modale
 * @param {string} modalId - ID de la modale
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Fermer une modale
 * @param {string} modalId - ID de la modale (optionnel)
 */
function closeModal(modalId = 'settingsModal') {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Ouvrir les paramètres
 */
function openSettings() {
    openModal('settingsModal');
}

// Fermer la modale en cliquant en dehors
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
});

// ========== ANIMATIONS ==========

/**
 * Ajouter une animation de chargement
 * @param {HTMLElement} element - Élément
 */
function addLoadingSpinner(element) {
    if (!element) return;
    
    const spinner = document.createElement('div');
    spinner.className = 'spinner';
    spinner.innerHTML = '<div></div><div></div><div></div>';
    element.appendChild(spinner);
}

/**
 * Retirer l'animation de chargement
 * @param {HTMLElement} element - Élément
 */
function removeLoadingSpinner(element) {
    if (!element) return;
    
    const spinner = element.querySelector('.spinner');
    if (spinner) {
        spinner.remove();
    }
}

// ========== INITIALISATION ==========

/**
 * Initialiser l'application au chargement
 */
document.addEventListener('DOMContentLoaded', () => {
    // Initialiser le thème
    initTheme();

    // Charger l'onglet actif du dashboard
    if (document.querySelector('.dashboard-container')) {
        loadActiveTab();
    }

    // Ajouter les événements de fermeture des modales
    const closeButtons = document.querySelectorAll('.close-btn');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const modal = e.target.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });

    // Empêcher l'envoi par défaut des formulaires si nécessaire
    const forms = document.querySelectorAll('form[onsubmit]');
    forms.forEach(form => {
        // Les formulaires avec onsubmit personnalisé sont gérés par leurs handlers
    });
});

// Afficher/masquer le formulaire de changement de mot de passe
function showChangePasswordForm() {
    const form = document.getElementById('changePasswordForm');
    if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
}

// ========== UTILITAIRES SUPPLÉMENTAIRES ==========

/**
 * Vérifier si l'utilisateur est connecté
 * @return {boolean} - true si connecté
 */
function isLoggedIn() {
    // Vérifier la présence d'un élément spécifique au dashboard
    return !!document.querySelector('.dashboard-container');
}

/**
 * Obtenir les données du formulaire
 * @param {HTMLFormElement} form - Formulaire
 * @return {Object} - Données du formulaire
 */
function getFormData(form) {
    const formData = new FormData(form);
    const data = {};

    for (const [key, value] of formData.entries()) {
        if (key === 'remember' || key === 'terms' || key === 'notifications') {
            data[key] = value === 'on';
        } else {
            data[key] = value;
        }
    }

    return data;
}

console.log('✅ Main.js chargé');
