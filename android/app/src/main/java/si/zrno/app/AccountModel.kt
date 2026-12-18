package si.zrno.app

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONException
import org.json.JSONObject
import java.io.IOException

data class AccountState(
    val name: String? = AccountApi.firstName,
    val profile: JSONObject? = null,
    val changingPassword: Boolean = false,
    val busy: Boolean = false,
    val message: String? = null,
    val notice: Int? = null
)

class AccountModel : ViewModel() {
    var draft: Map<String, String>? = null
    val state = MutableStateFlow(AccountState())

    fun login(email: String, password: String) = submit {
        AccountApi.login(email, password)
        AccountState()
    }

    fun logout() = submit {
        AccountApi.logout()
        AccountState()
    }

    fun openForm(password: Boolean) = submit {
        AccountState(profile = AccountApi.profile(), changingPassword = password)
    }

    fun cancel() {
        if (!state.value.busy) {
            draft = null
            state.value = AccountState()
        }
    }

    fun saveProfile(values: Map<String, String>) {
        val profile = state.value.profile ?: return
        val changes = JSONObject()
        for ((key, value) in values) {
            if (value != profile.getString(key)) changes.put(key, value)
        }
        if (changes.length() == 0) {
            draft = null
            state.value = AccountState(notice = R.string.no_changes)
            return
        }
        changes.put("profileToken", profile.getString("profileToken"))
        submit {
            AccountApi.updateProfile(changes)
            AccountState(notice = R.string.saved)
        }
    }

    fun savePassword(current: String, password: String, confirmation: String) {
        val profile = state.value.profile ?: return
        val data = JSONObject()
            .put("passwordToken", profile.getString("passwordToken"))
            .put("currentPassword", current)
            .put("newPassword", password)
            .put("passwordConfirmation", confirmation)
        submit {
            AccountApi.changePassword(data)
            AccountState(notice = R.string.changed)
        }
    }

    private fun submit(action: () -> AccountState) {
        val previous = state.value
        if (previous.busy) return
        state.value = previous.copy(busy = true, message = null, notice = null)
        viewModelScope.launch {
            val result = try {
                withContext(Dispatchers.IO) {
                    try {
                        action()
                    } catch (error: AccountError) {
                        if (error.code != "invalid_token" || previous.profile == null) throw error
                        previous.copy(
                            profile = AccountApi.profile(),
                            notice = R.string.refreshed,
                            message = null
                        )
                    }
                }
            } catch (error: AccountError) {
                if (AccountApi.firstName == null && previous.name != null) {
                    AccountState(notice = R.string.expired)
                } else {
                    previous.copy(message = error.message, notice = null)
                }
            } catch (_: IOException) {
                previous.copy(message = null, notice = R.string.account_error)
            } catch (_: JSONException) {
                previous.copy(message = null, notice = R.string.account_error)
            }
            if (previous.profile !== result.profile) draft = null
            state.value = result
        }
    }
}
