/* js/app.js */

const showToast = (message, type = 'success') => {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} shadow-lg mb-2 fade-in`;
    toast.style.minWidth = "250px";
    toast.innerHTML = `<strong>${type === 'success' ? 'Succès' : 'Info'}</strong>:<br> ${message}`;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.5s ease';
        setTimeout(() => toast.remove(), 500);
    }, 4000);
};

window.toggleModal = (modalId) => {
    const modal = document.getElementById(modalId);
    if(modal) {
        if(modal.style.display === "flex") {
            modal.style.display = "none";
        } else {
            modal.style.display = "flex";
        }
    }
}

// === DARK MODE ===
function initDarkMode() {
    const savedTheme = localStorage.getItem('lms_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateDarkModeIcon(savedTheme);
}

window.toggleDarkMode = function() {
    const current = document.documentElement.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('lms_theme', next);
    updateDarkModeIcon(next);
}

function updateDarkModeIcon(theme) {
    const btn = document.getElementById('btn-darkmode');
    if (btn) btn.textContent = theme === 'dark' ? '☀️' : '🌙';
}

document.addEventListener('DOMContentLoaded', initDarkMode);

// ============================================================================
// 1. PAGE DE CONNEXION / INSCRIPTION (index.php)
// ============================================================================

// === TOGGLE CONNEXION ↔ INSCRIPTION ===
// On alterne l'affichage des deux sections sans recharger la page.
// display:none/block est plus simple qu'un système d'onglets pour 2 vues.
const showRegisterLink = document.getElementById('showRegister');
const showLoginLink = document.getElementById('showLogin');
const sectionLogin = document.getElementById('sectionLogin');
const sectionRegister = document.getElementById('sectionRegister');

if (showRegisterLink) {
    showRegisterLink.addEventListener('click', function(e) {
        e.preventDefault();
        sectionLogin.style.display = 'none';
        sectionRegister.style.display = 'block';
    });
}
if (showLoginLink) {
    showLoginLink.addEventListener('click', function(e) {
        e.preventDefault();
        sectionRegister.style.display = 'none';
        sectionLogin.style.display = 'block';
    });
}

// === FORMULAIRE DE CONNEXION ===
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(loginForm);
        fetch('api/login.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'dashboard.php';
            } else {
                const err = document.getElementById('loginError');
                err.textContent = data.message;
                err.classList.remove('d-none');
            }
        })
        .catch(err => console.error(err));
    });
}

// === FORMULAIRE D'INSCRIPTION ===
// On envoie les données via Fetch en POST à api/register.php
// Après succès, on affiche un message vert puis on bascule automatiquement vers la connexion
const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
        // preventDefault() empêche le rechargement de page par le formulaire HTML natif
        e.preventDefault();
        const fd = new FormData(registerForm);
        const msgZone = document.getElementById('registerMessage');

        fetch('api/register.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            msgZone.classList.remove('d-none');
            if (data.success) {
                // Message de succès en vert
                msgZone.className = 'alert alert-success mt-3';
                msgZone.textContent = data.message;
                registerForm.reset();

                // Bascule automatique vers la connexion après 2 secondes
                // pour que l'utilisateur puisse lire le message de confirmation
                setTimeout(() => {
                    sectionRegister.style.display = 'none';
                    sectionLogin.style.display = 'block';
                    msgZone.classList.add('d-none');
                }, 2000);
            } else {
                // Message d'erreur en rouge
                msgZone.className = 'alert alert-danger mt-3';
                msgZone.textContent = data.message;
            }
        })
        .catch(err => console.error(err));
    });
}

// DASHBOARD (dashboard.php)
// Déconnexion
const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn) {
    logoutBtn.addEventListener('click', function(e) {
        e.preventDefault();
        fetch('api/logout.php', { method: 'POST' })
        .then(()=> window.location.href = 'index.php');
    });
}

// PROMOTEUR
const formAddModule = document.getElementById('formAddModule');
if (formAddModule) {
    formAddModule.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(formAddModule);
        fetch('api/add_module.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            const resZone = document.getElementById('resModule');
            resZone.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
            if (data.success) setTimeout(() => window.location.reload(), 1500);
        });
    });
}

// ENSEIGNANT
const formAddCourse = document.getElementById('formAddCourse');
if (formAddCourse) {
    formAddCourse.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(formAddCourse);
        fetch('api/add_course.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            const resZone = document.getElementById('resCourse');
            resZone.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
            if (data.success) setTimeout(() => window.location.reload(), 1500);
        });
    });
}

// === TEACHER LEVEL 1 TO 2 ===
window.teacherOpenCourse = function(courseId, courseTitle) {
    document.getElementById('teacherLevel1').style.display = 'none';
    document.getElementById('teacherLevel2').style.display = 'block';
    document.getElementById('teacherCourseTitle').textContent = 'Cours : ' + courseTitle;
    document.getElementById('hiddenCourseId').value = courseId;
    fetchTeacherLessons(courseId);
};

window.teacherBackToLevel1 = function() {
    document.getElementById('teacherLevel2').style.display = 'none';
    document.getElementById('teacherLevel1').style.display = 'block';
};

// === TEACHER LEVEL 2 ACTION: ADD LESSON FILE ===
const formAddLessonFile = document.getElementById('formAddLessonFile');
if (formAddLessonFile) {
    formAddLessonFile.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(formAddLessonFile);
        fetch('api/add_lesson.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            const resZone = document.getElementById('resLessonFile');
            resZone.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
            if (data.success) {
                formAddLessonFile.reset();
                fetchTeacherLessons(document.getElementById('hiddenCourseId').value);
                setTimeout(() => resZone.innerHTML = '', 3000);
            }
        });
    });
}

window.fetchTeacherLessons = function(courseId) {
    const list = document.getElementById('teacherLessonsList');
    list.innerHTML = '<span class="text-muted">Chargement...</span>';
    fetch('api/get_teacher_lessons.php?course_id=' + courseId)
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            list.innerHTML = `<span class="c-danger">${data.message}</span>`;
            return;
        }
        if (data.lessons.length === 0) {
            list.innerHTML = `<div class="alert alert-info">Aucune leçon pour le moment.</div>`;
            return;
        }
        let html = '';
        data.lessons.forEach(l => {
            let quizAction = '';
            if (l.quiz_exists) {
                quizAction = `<button class="btn btn-sm btn-outline" onclick="teacherOpenQuiz(${l.quiz_id}, '${l.titre}')">Éditer Quiz (${l.questions_count} Q)</button>`;
            } else {
                quizAction = `<button class="btn btn-sm btn-success shadow-sm" onclick="teacherCreateQuiz(${l.lesson_id}, '${l.titre}')">➕ Ajouter un Quiz</button>`;
            }
            html += `
            <div class="card-inner-box d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="mb-1">${l.titre}</h5>
                    <small class="text-muted text-uppercase font-weight-600">${l.type}</small>
                </div>
                <div>${quizAction}</div>
            </div>`;
        });
        list.innerHTML = html;
    });
};

// === TEACHER LEVEL 2 ACTION: CREATE QUIZ ===
window.teacherCreateQuiz = function(lessonId, lessonTitre) {
    const fd = new FormData();
    fd.append('lesson_id', lessonId);
    fd.append('titre', 'Quiz de ' + lessonTitre);
    fetch('api/create_quiz.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast("Quiz créé ! Redirection vers l'éditeur...", "success");
            setTimeout(() => {
                teacherOpenQuiz(data.quiz_id, lessonTitre);
            }, 1000);
        } else {
            showToast(data.message, "danger");
        }
    });
};

// === TEACHER LEVEL 2 TO 3 ===
window.teacherOpenQuiz = function(quizId, lessonTitle) {
    document.getElementById('teacherLevel2').style.display = 'none';
    document.getElementById('teacherLevel3').style.display = 'block';
    document.getElementById('teacherQuizTitle').textContent = 'Quiz : ' + lessonTitle;
    document.getElementById('hiddenQuizId').value = quizId;
    fetchTeacherQuestions(quizId);
};

window.teacherBackToLevel2 = function() {
    document.getElementById('teacherLevel3').style.display = 'none';
    document.getElementById('teacherLevel2').style.display = 'block';
    fetchTeacherLessons(document.getElementById('hiddenCourseId').value);
};

// === TEACHER LEVEL 3 ACTION: ADD QUESTION ===
const formAddQuestion = document.getElementById('formAddQuestion');
if (formAddQuestion) {
    formAddQuestion.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(formAddQuestion);
        fetch('api/add_question.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            const resZone = document.getElementById('resQuestion');
            resZone.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
            if (data.success) {
                formAddQuestion.reset();
                formAddQuestion.querySelector('[name="quiz_id"]').value = document.getElementById('hiddenQuizId').value;
                fetchTeacherQuestions(document.getElementById('hiddenQuizId').value);
                setTimeout(() => resZone.innerHTML = '', 3000);
            }
        });
    });
}

window.fetchTeacherQuestions = function(quizId) {
    const list = document.getElementById('teacherQuestionsList');
    list.innerHTML = '<span class="text-muted">Chargement...</span>';
    fetch('api/get_quiz_questions.php?quiz_id=' + quizId)
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            list.innerHTML = `<span class="c-danger">${data.message}</span>`;
            return;
        }
        if (data.questions.length === 0) {
            list.innerHTML = `<div class="alert alert-info">Ce quiz n'a pas encore de questions.</div>`;
            return;
        }
        let html = '';
        data.questions.forEach((q, idx) => {
            html += `
            <div class="card-inner-box mb-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 class="mb-0">Q${idx+1} : ${q.question}</h5>
                    <button class="btn btn-sm" style="color:var(--error);" onclick="teacherDeleteQuestion(${q.id})">🗑️</button>
                </div>
                <ul style="list-style-type:none; padding:0; margin:0; font-size:0.9rem;" class="text-muted">
                    <li class="mb-1"><strong>A)</strong> ${q.option_a}</li>
                    <li class="mb-1"><strong>B)</strong> ${q.option_b}</li>
                    <li class="mb-1"><strong>C)</strong> ${q.option_c}</li>
                </ul>
            </div>`;
        });
        list.innerHTML = html;
    });
};

// === TEACHER LEVEL 3 ACTION: DELETE QUESTION ===
window.teacherDeleteQuestion = function(questionId) {
    if (!confirm("Voulez-vous vraiment supprimer cette question ?")) return;
    const fd = new FormData();
    fd.append('question_id', questionId);
    fetch('api/delete_question.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            fetchTeacherQuestions(document.getElementById('hiddenQuizId').value);
            showToast("Question supprimée !", "success");
        } else {
            showToast(data.message, "danger");
        }
    });
};

// ETUDIANT
window.loadCourseLessons = function(courseId) {
    fetch('api/get_lessons.php?course_id=' + courseId)
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            alert(data.message);
            if(data.message === "Non autorisé") window.location.reload();
            return;
        }

        document.getElementById('etudiantGrid').style.display = 'none';
        document.getElementById('lessonArea').style.display = 'block';

        document.getElementById('lessonViewModule').textContent = data.titre_module;
        document.getElementById('lessonViewTitle').textContent = data.titre_cours;
        
        updateProgressBars(courseId, data.module_id, data.progression_cours, data.progression_module);

        if(data.certificat_obtenu) {
            showCertifBtn(data.module_id);
        }

        const container = document.getElementById('lessonContentContainer');
        container.innerHTML = '';

        if(data.lessons.length === 0) {
            container.innerHTML = '<div class="alert alert-info">Ce cours ne contient aucune leçon pour le moment.</div>';
            return;
        }

        data.lessons.forEach((l, index) => {
            const passedClass = l.statut_quiz ? 'passed' : '';
            const statusBadge = l.statut_quiz 
                ? '<span class="badge bg-success ml-2">Validé ✓</span>' 
                : '<span class="badge bg-secondary ml-2">À faire</span>';

            let mediaHtml = '';
            if (l.fichier_disponible === false) {
                mediaHtml = `
                    <div class="media-placeholder mb-4">
                        <div class="media-placeholder-icon">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        </div>
                        <p>Le support de cette leçon n'a pas encore été déposé par l'enseignant.</p>
                    </div>
                `;
            } else {
                mediaHtml = l.type === 'pdf' 
                    ? `<iframe src="${l.chemin_fichier}" width="100%" height="450px" style="border:none; border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.1);" class="mb-4"></iframe>`
                    : `<video src="${l.chemin_fichier}" controls width="100%" style="border-radius:8px; box-shadow:0 4px 6px rgba(0,0,0,0.1);" class="mb-4"></video>`;
            }

            let quizHtml = '';
            if(!l.statut_quiz) {
                quizHtml = `
                    <div class="mt-4 p-4 quiz-container" id="quiz-block-${l.quiz.id}">
                        <h5 class="c-primary mb-3">Quiz de validation :</h5>
                        <p class="font-weight-600 font-size-1-1">${l.quiz.question}</p>
                        <form onsubmit="submitQuiz(event, ${l.id}, ${l.quiz.id}, ${courseId})">
                            <div class="mb-2 p-2 border rounded bg-white hover-lift">
                                <label style="display:block; margin:0; cursor:pointer;"><input type="radio" name="reponse" value="A" required class="mr-2"> A) ${l.quiz.option_a}</label>
                            </div>
                            <div class="mb-2 p-2 border rounded bg-white hover-lift">
                                <label style="display:block; margin:0; cursor:pointer;"><input type="radio" name="reponse" value="B" class="mr-2"> B) ${l.quiz.option_b}</label>
                            </div>
                            <div class="mb-3 p-2 border rounded bg-white hover-lift">
                                <label style="display:block; margin:0; cursor:pointer;"><input type="radio" name="reponse" value="C" class="mr-2"> C) ${l.quiz.option_c}</label>
                            </div>
                            <button class="btn btn-primary px-4 mt-2 shadow-sm">Valider ma réponse</button>
                            <div id="quiz-res-${l.quiz.id}" class="mt-3 text-sm"></div>
                        </form>
                    </div>
                `;
            } else {
                quizHtml = `<div class="mt-3 alert alert-success p-3 text-sm font-weight-600">✓ Vous avez réussi ce quiz et validé la leçon !</div>`;
            }

            const itemHtml = `
                <div class="lesson-item ${passedClass}" id="lesson-item-${l.id}">
                    <div class="lesson-card">
                        <h4 class="mb-4">Leçon ${index + 1} : ${l.titre} ${statusBadge}</h4>
                        ${mediaHtml}
                        ${quizHtml}
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', itemHtml);
        });
    });
};

window.closeLessonArea = function() {
    document.getElementById('lessonArea').style.display = 'none';
    document.getElementById('etudiantGrid').style.display = 'block';
};

window.submitQuiz = function(e, lessonId, quizId, courseId) {
    e.preventDefault();
    const form = e.target;
    // Remove previous responses visually
    const resZone = document.getElementById('quiz-res-' + quizId);
    resZone.innerHTML = '';

    const fd = new FormData(form);
    fd.append('lesson_id', lessonId);

    fetch('api/submit_quiz.php', { method: 'POST', body: fd })
    .then(res => res.json())
    .then(data => {
        if(!data.success) {
            resZone.innerHTML = `<span class="c-danger">${data.message}</span>`;
            return;
        }

        if(data.correct) {
            resZone.innerHTML = `<span style="color:#10b981; font-weight:bold;">Bonne réponse ! 🎉</span>`;
            
            const item = document.getElementById('lesson-item-' + lessonId);
            if(item) {
                item.classList.add('passed');
                setTimeout(() => { form.style.display = 'none'; }, 500);
                
                const title = item.querySelector('.lesson-card h4');
                title.innerHTML = title.innerHTML.replace('À faire', '').replace('bg-secondary', '') + ' <span class="badge bg-success ml-2">Validé ✓</span>';
            }

            updateProgressBars(courseId, data.module_id, data.progression_cours, data.progression_module);

            if(data.certificat_obtenu) {
                showToast("Félicitations ! Vous venez de valider le module entier et d'obtenir votre certificat !", "success");
                showCertifBtn(data.module_id);
            } else {
                showToast("Quiz validé avec succès !", "success");
            }

        } else {
            resZone.innerHTML = `<span style="color:#ef4444; font-weight:bold;">Faux 😕 La réponse était: ${data.bonne_reponse}</span>`;
            showToast("Réponse incorrecte !", "danger");
            form.querySelectorAll('input').forEach(i => i.disabled = true);
            form.querySelector('button').disabled = true;
        }
    })
    .catch(err => console.error(err));
}

function updateProgressBars(courseId, moduleId, progCours, progMod) {
    const liveCourseBar = document.getElementById('live-course-bar');
    const liveCourseProg = document.getElementById('live-course-prog');
    if(liveCourseBar) liveCourseBar.style.width = progCours + '%';
    if(liveCourseProg) liveCourseProg.textContent = progCours;

    const gridCourstexts = document.querySelectorAll(`.prog-cours-text[data-cours="${courseId}"]`);
    const gridCoursBars = document.querySelectorAll(`.prog-cours-bar[data-cours="${courseId}"]`);
    gridCourstexts.forEach(e => e.textContent = progCours);
    gridCoursBars.forEach(e => e.style.width = progCours + '%');

    const gridModTexts = document.querySelectorAll(`.prog-mod-text[data-mod="${moduleId}"]`);
    const gridModBars = document.querySelectorAll(`.prog-mod-bar[data-mod="${moduleId}"]`);
    gridModTexts.forEach(e => e.textContent = progMod);
    gridModBars.forEach(e => e.style.width = progMod + '%');
}

function showCertifBtn(moduleId) {
    const btns = document.querySelectorAll(`.certif-btn-container[data-mod-cert="${moduleId}"]`);
    btns.forEach(b => {
        b.style.display = 'block';
        b.classList.add('fade-in');
    });
}

document.addEventListener("DOMContentLoaded", () => {
    const coursBars = document.querySelectorAll('.prog-cours-bar');
    if(coursBars.length > 0) {
        coursBars.forEach(bar => {
            const courseId = bar.getAttribute('data-cours');
            fetch('api/get_lessons.php?course_id=' + courseId)
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    updateProgressBars(courseId, data.module_id, data.progression_cours, data.progression_module);
                    if(data.certificat_obtenu) showCertifBtn(data.module_id);
                }
            }).catch(e=>e);
        });
    }
});
