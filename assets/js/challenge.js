const { locationName, difficulty, gameTime } = window.gameConfig;
    // Game mode elements
const bananaModeBtn = document.getElementById("bananaModeBtn");
const triviaModeBtn = document.getElementById("triviaModeBtn");
const gameTitle = document.getElementById("gameTitle");
const gameDescription = document.getElementById("gameDescription");

// Current game mode
let currentMode = "banana";
let selectedTriviaAnswer = "";

    const question = document.getElementById("question");
    const coinsValue = document.getElementById("coinsValue");
const scoreValue = document.getElementById("scoreValue");
const energyValue = document.getElementById("energyValue");
    const answerInput = document.getElementById("answer");
    const submitBtn = document.getElementById("submitBtn");
    const challengeForm = document.getElementById("challengeForm");
    const message = document.getElementById("message");
    const timer = document.getElementById("timer");
    const timerProgress = document.getElementById("timerProgress");
    const timerStatus = document.getElementById("timerStatus");
    const retryBtn = document.getElementById("retryBtn");
    const recoverEnergyBtn = document.getElementById("recoverEnergyBtn");
    const links = document.getElementById("links");

    const streakCount = document.getElementById("streakCount");
    const streakBonus = document.getElementById("streakBonus");

    // Hint elements
    const hintBtn = document.getElementById("hintBtn");
    const hintMessage = document.getElementById("hintMessage");

// Treasure Dictionary elements
const dictionaryWord = document.getElementById("dictionaryWord");
const dictionarySearchBtn = document.getElementById("dictionarySearchBtn");
const dictionaryResult = document.getElementById("dictionaryResult");

// Search Dictionary API
dictionarySearchBtn.addEventListener("click", async function() {

    const word = dictionaryWord.value.trim();

    if (!word) {
        dictionaryResult.style.display = "block";
        dictionaryResult.textContent = "Please enter a word.";
        return;
    }

    dictionarySearchBtn.disabled = true;
    dictionarySearchBtn.textContent = "Searching...";

    dictionaryResult.style.display = "block";
    dictionaryResult.textContent = "Looking up the word...";

    try {

        const response = await fetch(
            "../api/dictionary.php?word=" + encodeURIComponent(word),
            { cache: "no-store" }
        );

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || "Word not found.");
        }

        dictionaryResult.replaceChildren();

        const heading = document.createElement("strong");
        heading.textContent = data.word + " (" + data.part_of_speech + ")";

        const definition = document.createElement("p");
        definition.textContent = data.definition;

        dictionaryResult.append(heading, definition);

    } catch (error) {

        dictionaryResult.textContent = error.message;

    } finally {

        dictionarySearchBtn.disabled = false;
        dictionarySearchBtn.textContent = "🔍 Search Meaning";

    }

});


    let timeLeft = gameTime;
    let countdown = null;
    let gameFinished = false;
    let loading = false;
    let submitting = false;
    let hintUsed = false;
    // Switch between Banana Puzzle and Trivia modes
function switchGameMode(mode) {

    if (loading || submitting) {
        return;
    }

    currentMode = mode;

    bananaModeBtn.classList.toggle("active", mode === "banana");
    triviaModeBtn.classList.toggle("active", mode === "trivia");

    if (mode === "banana") {

        gameTitle.textContent = "🧩 Solve the Banana Puzzle";

        gameDescription.textContent =
            "Look carefully at the picture and enter the correct answer.";

    } else {

        gameTitle.textContent = "🧠 Trivia Challenge";

        gameDescription.textContent =
            "Answer the multiple-choice question before time runs out.";

    }

    loadCurrentChallenge();
}

// Mode button events
bananaModeBtn.addEventListener("click", function() {
    switchGameMode("banana");
});

triviaModeBtn.addEventListener("click", function() {
    console.log("Trivia button clicked!");
    switchGameMode("trivia");
});

    // Display messages
    function showMessage(text, type) {
        message.textContent = text;
        message.className = "message " + type;
    }

    function hideMessage() {
        message.textContent = "";
        message.className = "message";
    }

    // Reset timer
    function resetTimer() {
        clearInterval(countdown);

        timeLeft = gameTime;

        timer.textContent = timeLeft + "s";
        timer.style.color = "#ffc629";

        timerProgress.style.width = "100%";
        timerProgress.style.background = "#ffc629";

        timerStatus.textContent = "Ready";
    }

    // Start countdown
    function startTimer() {

        resetTimer();

        timerStatus.textContent = "Running";

        countdown = setInterval(function() {

            timeLeft--;

            timer.textContent = timeLeft + "s";

            const percentage = (timeLeft / gameTime) * 100;

            timerProgress.style.width = percentage + "%";

            if (timeLeft <= 10) {
                timer.style.color = "#ff5555";
                timerProgress.style.background = "#ff5555";
                timerStatus.textContent = "Hurry up!";
            }

            if (timeLeft <= 0) {

                clearInterval(countdown);

                gameFinished = true;

                answerInput.disabled = true;
                submitBtn.disabled = true;
                hintBtn.disabled = true;

                timerStatus.textContent = "Time is up!";

                showMessage(
                    "⏰ Time is up! You can try another puzzle.",
                    "error"
                );

                retryBtn.style.display = "inline-block";
            }

        }, 1000);
    }

    async function loadPuzzle() {

    if (loading) return;

    loading = true;
    gameFinished = false;
    submitting = false;

    clearInterval(countdown);
    resetTimer();
    hideMessage();

    links.style.display = "none";
    retryBtn.style.display = "none";

    answerInput.value = "";
answerInput.style.display = "block";
answerInput.disabled = true;
submitBtn.disabled = true;

    // Reset hint for the new puzzle
    hintUsed = false;
    hintBtn.disabled = true;
    hintBtn.textContent = "💡 Get a Hint";
    hintMessage.textContent = "";

    question.innerHTML =
        '<p class="loading-text">⏳ Connecting to Banana API...</p>';

    try {

        const response = await fetch(
            "../api/puzzle.php?location=" +
            encodeURIComponent(locationName),
            {
                cache: "no-store"
            }
        );

        const data = await response.json();

        // Check for API errors
        if (!response.ok) {

            // Player has no energy
            if (response.status === 403) {

            recoverEnergyBtn.style.display = "inline-block";
retryBtn.style.display = "none";

                gameFinished = true;

                showMessage(
                    data.error ||
                    "You're out of energy! Recover your energy before continuing.",
                    "error"
                );

                timerStatus.textContent = "Out of energy";

                submitBtn.disabled = true;
                answerInput.disabled = true;
                hintBtn.disabled = true;

                retryBtn.style.display = "none";

                question.innerHTML =
                    '<p class="loading-text">⚡ You have no energy left!</p>';

                loading = false;
                return;
            }

            throw new Error(
                data.error || "Could not load puzzle."
            );
        }

        // Check puzzle image
        if (!data.image) {
            throw new Error("Puzzle image was not received.");
        }

        question.innerHTML =
            '<p class="loading-text">🧩 Loading puzzle image...</p>';

        const image = new Image();

        image.alt = "Banana picture puzzle";

        image.onload = function() {

            if (gameFinished) {
                loading = false;
                return;
            }

            question.replaceChildren(image);

            answerInput.disabled = false;
            submitBtn.disabled = false;

            // Enable hint after puzzle loads
            hintBtn.disabled = false;
            hintUsed = false;
            hintMessage.textContent = "";

            answerInput.focus();

            startTimer();

            loading = false;
        };

        image.onerror = function() {

            question.innerHTML =
                '<p class="loading-text">Puzzle image could not be displayed.</p>';

            showMessage(
                "Unable to display the puzzle. Please try again.",
                "error"
            );

            retryBtn.style.display = "inline-block";

            loading = false;
        };

        image.src = data.image;

    } catch (error) {

        question.innerHTML =
            '<p class="loading-text">Puzzle could not be loaded.</p>';

        showMessage(
            error.message + " You can try loading another puzzle.",
            "error"
        );

        retryBtn.style.display = "inline-block";

        loading = false;
    }
}

// Load a Trivia question from Open Trivia DB
async function loadTrivia() {

    if (loading) return;

    loading = true;
    gameFinished = false;
    submitting = false;
    selectedTriviaAnswer = "";

    clearInterval(countdown);
    resetTimer();
    hideMessage();

    links.style.display = "none";
    retryBtn.style.display = "none";
    recoverEnergyBtn.style.display = "none";

    answerInput.value = "";
    answerInput.style.display = "none";
    answerInput.disabled = true;
    submitBtn.disabled = true;

    hintBtn.disabled = true;
    hintMessage.textContent = "";

    question.innerHTML =
        '<p class="loading-text">🧠 Loading trivia question...</p>';

    try {

        const response = await fetch(
            "../api/trivia.php?location=" +
            encodeURIComponent(locationName),
            { cache: "no-store" }
        );

        const data = await response.json();

        if (!response.ok) {

            if (response.status === 403) {

                gameFinished = true;

                showMessage(
                    data.error || "You are out of energy!",
                    "error"
                );

                question.innerHTML =
                    '<p class="loading-text">⚡ You have no energy left!</p>';

                recoverEnergyBtn.style.display = "inline-block";
                timerStatus.textContent = "Out of energy";

                loading = false;
                return;
            }

            throw new Error(data.error || "Could not load trivia.");
        }

        if (!data.question || !Array.isArray(data.answers) ||
            data.answers.length !== 4) {
            throw new Error("Invalid trivia question received.");
        }

        const category = document.createElement("div");
        category.className = "trivia-category";
        category.textContent =
            data.category + " • " + data.difficulty;

        const questionText = document.createElement("div");
        questionText.className = "trivia-question";
        questionText.textContent = data.question;

        const optionsContainer = document.createElement("div");
        optionsContainer.className = "trivia-options";

        question.replaceChildren(
            category,
            questionText,
            optionsContainer
        );

        data.answers.forEach(function(answer) {

            const option = document.createElement("button");

            option.type = "button";
            option.className = "trivia-option";
            option.textContent = answer;

            option.addEventListener("click", function() {

                if (gameFinished || submitting) return;

                selectedTriviaAnswer = answer;
                answerInput.value = answer;

                document.querySelectorAll(".trivia-option")
                    .forEach(function(button) {
                        button.classList.remove("selected");
                    });

                option.classList.add("selected");

                submitBtn.disabled = false;
            });

            optionsContainer.appendChild(option);

        });

        startTimer();

        submitBtn.disabled = true;

        loading = false;

    } catch (error) {

        question.innerHTML =
            '<p class="loading-text">Trivia question could not be loaded.</p>';

        showMessage(error.message, "error");

        retryBtn.style.display = "inline-block";

        loading = false;
    }
}

// Load the selected game mode
function loadCurrentChallenge() {

    if (currentMode === "trivia") {
        loadTrivia();
    } else {
        loadPuzzle();
    }

}

    // Hint system
    hintBtn.addEventListener("click", function() {

        if (hintUsed || gameFinished || loading) {
            return;
        }

        hintMessage.textContent =
            "💡 Hint: Look carefully at the picture. Count the objects and check for repeated patterns.";

        hintUsed = true;

        hintBtn.disabled = true;
        hintBtn.textContent = "Hint Used";
    });

    // Retry the current challenge mode
retryBtn.addEventListener("click", function() {
    loadCurrentChallenge();
});

    // Recover player energy
recoverEnergyBtn.addEventListener("click", async function() {

    recoverEnergyBtn.disabled = true;
    recoverEnergyBtn.textContent = "Recovering...";

    try {

        const response = await fetch("../api/recover_energy.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            }
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Energy recovery failed.");
        }

        // Update player statistics
        energyValue.textContent = data.energy;
        coinsValue.textContent = data.coins;

        showMessage(
            "⚡ " + data.message + " You recovered " +
            data.recovered + " energy!",
            "success"
        );

        recoverEnergyBtn.style.display = "none";
        recoverEnergyBtn.textContent = "⚡ Recover Energy (30 Coins)";

        // Load another puzzle
        loadPuzzle();

    } catch (error) {

        showMessage(error.message, "error");

        recoverEnergyBtn.disabled = false;
        recoverEnergyBtn.textContent = "⚡ Recover Energy (30 Coins)";
    }
});

    // Submit answer
    challengeForm.addEventListener("submit", async function(event) {

        event.preventDefault();

        if (gameFinished || submitting || loading) {
            return;
        }

        const answer = answerInput.value.trim();

        if (answer === "") {
            showMessage("Please enter your answer.", "error");
            return;
        }

        submitting = true;
        gameFinished = true;

        clearInterval(countdown);

        submitBtn.disabled = true;
        answerInput.disabled = true;
        hintBtn.disabled = true;

        timerStatus.textContent = "Checking answer...";

        try {

            const response = await fetch("../api/answer.php", {

                method: "POST",

                headers: {
                    "Content-Type": "application/json"
                },

                body: JSON.stringify({
                    answer: answer
                })

            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    data.error || "Could not submit your answer."
                );
            }

            if (data.correct) {

            // Update coins and score immediately
coinsValue.textContent =
    Number(coinsValue.textContent) + Number(data.coins);

scoreValue.textContent =
    Number(scoreValue.textContent) + Number(data.score);

                // Update streak information
                streakCount.textContent = data.streak;
                streakBonus.textContent = data.streak_bonus + " coins";

                let resultMessage =
                    "🏆 " + (data.message || "Correct answer!") +
                    " You earned " + data.coins + " coins and " +
                    data.score + " points!";

                if (data.streak_bonus > 0) {
                    resultMessage +=
                        " 🔥 Streak bonus: " +
                        data.streak_bonus + " coins!";
                }

                if (data.event) {
                    resultMessage += " 🎲 Random Event: " + data.event;
                }
                // Display newly earned achievements
if (data.achievements && data.achievements.length > 0) {

    resultMessage += "\n🏅 NEW ACHIEVEMENT UNLOCKED!";

    data.achievements.forEach(function(achievement) {
        resultMessage += "\n" + achievement;
    });
}

                showMessage(resultMessage, "success");

                if (data.game_completed) {
    timerStatus.textContent = "🏆 VICTORY!";

    showMessage(
        "🏆 Congratulations! You conquered all three islands!",
        "success"
    );

    setTimeout(function() {
        window.location.href = "../victory.php";
    }, 3000);

    return;
}

                timerStatus.textContent = "Completed";
                retryBtn.style.display = "none";
                links.style.display = "none";

                // Automatically load the next challenge in the current mode
setTimeout(function() {
    loadCurrentChallenge();
}, 3000);
            } else {

    // Update energy after incorrect answer
    if (data.energy !== undefined) {
        energyValue.textContent = data.energy;
    }

    // Update reset streak
    if (data.streak !== undefined) {
        streakCount.textContent = data.streak;
        streakBonus.textContent = "0 coins";
    }

                showMessage(
                    data.message || "Incorrect answer. Try again!",
                    "error"
                );

                timerStatus.textContent = "Challenge ended";

                retryBtn.style.display = "inline-block";
                retryBtn.textContent = "🔄 Try Another Puzzle";
            }

        } catch (error) {

            showMessage(
                error.message,
                "error"
            );

            timerStatus.textContent = "Submission failed";

            retryBtn.style.display = "inline-block";

        } finally {
            submitting = false;
        }

    });

    // Load the first challenge using the selected mode
loadCurrentChallenge();