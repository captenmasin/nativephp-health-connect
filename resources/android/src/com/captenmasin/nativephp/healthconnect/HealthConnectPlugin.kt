package com.captenmasin.nativephp.healthconnect

import android.content.Context
import androidx.health.connect.client.HealthConnectClient
import androidx.health.connect.client.permission.HealthPermission
import androidx.health.connect.client.records.ActiveCaloriesBurnedRecord
import androidx.health.connect.client.records.ExerciseSessionRecord
import androidx.health.connect.client.records.TotalCaloriesBurnedRecord

object HealthConnectPlugin {
    val requiredPermissions: Set<String> = setOf(
        HealthPermission.getReadPermission(ExerciseSessionRecord::class),
        HealthPermission.getReadPermission(TotalCaloriesBurnedRecord::class),
        HealthPermission.getReadPermission(ActiveCaloriesBurnedRecord::class)
    )

    fun isAvailable(context: Context): Boolean {
        return HealthConnectClient.getSdkStatus(context) == HealthConnectClient.SDK_AVAILABLE
    }

    suspend fun hasAllPermissions(context: Context): Boolean {
        if (!isAvailable(context)) {
            return false
        }

        val granted = HealthConnectClient.getOrCreate(context)
            .permissionController
            .getGrantedPermissions()

        return granted.containsAll(requiredPermissions)
    }

    suspend fun status(context: Context): Map<String, Any> {
        val sdkStatus = HealthConnectClient.getSdkStatus(context)
        val available = sdkStatus == HealthConnectClient.SDK_AVAILABLE
        val granted = if (available) {
            HealthConnectClient.getOrCreate(context)
                .permissionController
                .getGrantedPermissions()
        } else {
            emptySet()
        }

        val hasPermissions = granted.containsAll(requiredPermissions)

        return mapOf(
            "supported" to true,
            "available" to available,
            "sdk_status" to sdkStatus,
            "has_permissions" to hasPermissions,
            "status" to when {
                !available -> "unavailable"
                hasPermissions -> "connected"
                else -> "permission_required"
            }
        )
    }
}
