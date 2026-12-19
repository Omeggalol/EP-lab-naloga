package si.zrno.app

import okhttp3.Cookie
import okhttp3.CookieJar
import okhttp3.HttpUrl
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONObject
import java.io.IOException

class AccountError(val code: String, message: String) : IOException(message)

object AccountApi : CookieJar {
    // PHP zamenja ID seje ob prijavi in spremembi gesla.
    @Volatile private var session: Cookie? = null
    private var logoutToken: String? = null
    var firstName: String? = null
        private set

    override fun saveFromResponse(url: HttpUrl, cookies: List<Cookie>) {
        val cookie = cookies.lastOrNull { it.name == "ZRNOSESSID" } ?: return
        session = cookie.takeIf { it.expiresAt > System.currentTimeMillis() }
    }

    override fun loadForRequest(url: HttpUrl): List<Cookie> =
        listOfNotNull(session?.takeIf { it.matches(url) && it.expiresAt > System.currentTimeMillis() })

    private fun clear() {
        session = null
        logoutToken = null
        firstName = null
    }

    private fun request(path: String, method: String, data: JSONObject? = null): JSONObject =
        JSONObject(requestText(path, method, data))

    internal fun requestText(
        path: String,
        method: String = "GET",
        data: JSONObject? = null,
        cartToken: String? = null
    ): String {
        val request = Request.Builder()
            .url(CoffeeApi.apiBase.newBuilder().addPathSegments(path).build())
            .method(method, data?.toString()?.toRequestBody("application/json".toMediaType()))
            .apply { if (cartToken != null) header("X-Cart-Token", cartToken) }
            .build()
        CoffeeApi.client.newCall(request).execute().use { response ->
            val body = response.body?.string() ?: throw IOException()
            if (!response.isSuccessful) {
                val json = JSONObject(body)
                val code = json.getString("code")
                if (code == "not_logged_in" || (path == "logout" && code == "invalid_token")) clear()
                throw AccountError(code, json.getString("message"))
            }
            return body
        }
    }

    fun login(email: String, password: String) {
        clear()
        val data = JSONObject().put("email", email).put("password", password)
        val result = request("login", "POST", data)
        if (session == null) throw IOException()
        logoutToken = result.getString("logoutToken")
        firstName = result.getString("firstName")
    }

    fun logout() {
        val result = request("logout", "POST", JSONObject().put("logoutToken", logoutToken))
        if (!result.getBoolean("loggedOut")) throw IOException()
        clear()
    }

    fun profile(): JSONObject {
        val profile = request("profile", "GET")
        // Preverimo odgovor, preden podatke uporabimo na glavni niti.
        for (key in listOf("firstName", "lastName", "email", "street", "houseNumber",
            "postalCode", "profileToken", "passwordToken")) {
            profile.getString(key)
        }
        val posts = profile.getJSONArray("postalCodes")
        val codes = List(posts.length()) {
            val post = posts.getJSONObject(it)
            post.getString("city")
            post.getString("code")
        }
        if (profile.getString("postalCode") !in codes) throw IOException()
        return profile
    }

    fun updateProfile(changes: JSONObject): JSONObject {
        val updated = request("profile", "PATCH", changes)
        firstName = updated.getString("firstName")
        return updated
    }

    fun changePassword(data: JSONObject) {
        val result = request("profile/password", "POST", data)
        if (!result.getBoolean("passwordChanged")) throw IOException()
    }
}
