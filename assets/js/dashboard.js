const claimRewardBtn = document.getElementById("claimRewardBtn");
const rewardMessage = document.getElementById("rewardMessage");
const streakDisplay = document.getElementById("streakDisplay");

claimRewardBtn.addEventListener("click", async function() {

    if (claimRewardBtn.disabled) {
        return;
    }

    claimRewardBtn.disabled = true;
    claimRewardBtn.textContent = "CLAIMING REWARD...";

    try {

        const response = await fetch("api/daily_reward.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            }
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Could not claim reward.");
        }

        rewardMessage.textContent =
            "🏆 " + data.message +
            " You received " + data.reward + " coins!";

        streakDisplay.innerHTML =
            "🔥 Login streak: <strong>" +
            Number(data.streak) +
            " days</strong>";

        claimRewardBtn.textContent = "✓ REWARD CLAIMED";
        claimRewardBtn.disabled = true;

        // Refresh dashboard to display updated coin balance.
        setTimeout(function() {
            location.reload();
        }, 1200);

    } catch (error) {

        rewardMessage.textContent = "⚠️ " + error.message;

        claimRewardBtn.disabled = false;
        claimRewardBtn.textContent = "🎁 CLAIM DAILY REWARD";

    }

