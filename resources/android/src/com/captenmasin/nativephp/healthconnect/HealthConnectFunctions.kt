package com.captenmasin.nativephp.healthconnect

import android.content.Context
import android.content.Intent
import android.os.Handler
import android.os.Looper
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import kotlinx.coroutines.runBlocking

object HealthConnectFunctions {
    class Status(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> = runBlocking {
            BridgeResponse.success(HealthConnectPlugin.status(context))
        }
    }

    class RequestPermissions(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            if (!HealthConnectPlugin.isAvailable(activity)) {
                return BridgeResponse.success(mapOf(
                    "supported" to true,
                    "available" to false,
                    "status" to "unavailable",
                    "message" to "Health Connect is not available on this device."
                ))
            }

            Handler(Looper.getMainLooper()).post {
                activity.startActivity(Intent(activity, HealthConnectPermissionActivity::class.java))
            }

            return BridgeResponse.success(mapOf(
                "supported" to true,
                "available" to true,
                "status" to "permission_requested"
            ))
        }
    }

    open class ReadWorkouts(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> = runBlocking {
            if (!HealthConnectPlugin.hasAllPermissions(context)) {
                return@runBlocking BridgeResponse.success(mapOf(
                    "supported" to true,
                    "available" to HealthConnectPlugin.isAvailable(context),
                    "has_permissions" to false,
                    "status" to "permission_required"
                ))
            }

            val windowDays = (parameters["window_days"] as? Number)?.toLong() ?: 30
            val payload = HealthConnectReader(context).readPayload(windowDays)
            val records = payload.optJSONArray("records")

            BridgeResponse.success(mapOf(
                "supported" to true,
                "available" to true,
                "has_permissions" to true,
                "status" to "success",
                "records_count" to (records?.length() ?: 0),
                "payload" to payload.toString()
            ))
        }
    }

    class SyncNow(context: Context) : ReadWorkouts(context)
}
