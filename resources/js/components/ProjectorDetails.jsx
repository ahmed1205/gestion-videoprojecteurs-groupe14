import React, { useState, useEffect } from 'react';
import axios from 'axios';

const ProjectorDetails = ({ projectorId }) => {
    const [projector, setProjector] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [refreshing, setRefreshing] = useState(false);

    const fetchProjectorDetails = async () => {
        try {
            setRefreshing(true);
            const response = await axios.get(`/api/projectors/${projectorId}`);
            if (response.data.success) {
                setProjector(response.data.data);
                setError(null);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Erreur lors du chargement des informations');
        } finally {
            setLoading(false);
            setRefreshing(false);
        }
    };

    useEffect(() => {
        fetchProjectorDetails();
        // Auto-refresh every 30 seconds
        const interval = setInterval(fetchProjectorDetails, 30000);
        return () => clearInterval(interval);
    }, [projectorId]);

    const getStatusBadge = (status) => {
        const statusMap = {
            '0': { text: 'Éteint', class: 'bg-gray-500' },
            '1': { text: 'Allumé', class: 'bg-green-500' },
            '2': { text: 'En refroidissement', class: 'bg-yellow-500' },
            '3': { text: 'En chauffe', class: 'bg-orange-500' },
        };
        const statusInfo = statusMap[status] || { text: 'Inconnu', class: 'bg-gray-400' };
        return (
            <span className={`px-3 py-1 rounded-full text-white text-sm ${statusInfo.class}`}>
                {statusInfo.text}
            </span>
        );
    };

    const getErrorBadge = (errors) => {
        if (!errors || Object.values(errors).every(e => e === '0')) {
            return <span className="px-3 py-1 rounded-full bg-green-500 text-white text-sm">Aucune erreur</span>;
        }
        return <span className="px-3 py-1 rounded-full bg-red-500 text-white text-sm">Erreurs détectées</span>;
    };

    if (loading) {
        return (
            <div className="flex items-center justify-center h-64">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
            </div>
        );
    }

    if (error) {
        return (
            <div className="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <p>{error}</p>
                <button 
                    onClick={fetchProjectorDetails}
                    className="mt-2 bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600"
                >
                    Réessayer
                </button>
            </div>
        );
    }

    if (!projector) {
        return <div>Aucune information disponible</div>;
    }

    return (
        <div className="bg-white shadow-lg rounded-lg p-6">
            {/* Header */}
            <div className="flex justify-between items-center mb-6 border-b pb-4">
                <div>
                    <h1 className="text-3xl font-bold text-gray-800">{projector.name}</h1>
                    <p className="text-gray-600 mt-1">{projector.location || 'Emplacement non défini'}</p>
                </div>
                <div className="flex items-center gap-3">
                    {projector.is_online ? (
                        <span className="px-3 py-1 rounded-full bg-green-500 text-white text-sm">En ligne</span>
                    ) : (
                        <span className="px-3 py-1 rounded-full bg-red-500 text-white text-sm">Hors ligne</span>
                    )}
                    <button
                        onClick={fetchProjectorDetails}
                        disabled={refreshing}
                        className="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 disabled:opacity-50 flex items-center gap-2"
                    >
                        {refreshing ? (
                            <>
                                <span className="animate-spin">⟳</span>
                                Actualisation...
                            </>
                        ) : (
                            <>
                                <span>⟳</span>
                                Actualiser
                            </>
                        )}
                    </button>
                </div>
            </div>

            {/* Connection Info */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div className="bg-gray-50 p-4 rounded-lg">
                    <h2 className="text-xl font-semibold mb-3 text-gray-800">Informations de connexion</h2>
                    <div className="space-y-2">
                        <div className="flex justify-between">
                            <span className="text-gray-600">Adresse IP:</span>
                            <span className="font-mono font-semibold">{projector.ip_address}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-gray-600">Port:</span>
                            <span className="font-mono font-semibold">{projector.port || 4352}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-gray-600">Dernière vérification:</span>
                            <span className="text-sm">{new Date(projector.last_check).toLocaleString('fr-FR')}</span>
                        </div>
                    </div>
                </div>

                <div className="bg-gray-50 p-4 rounded-lg">
                    <h2 className="text-xl font-semibold mb-3 text-gray-800">Informations matériel</h2>
                    <div className="space-y-2">
                        <div className="flex justify-between">
                            <span className="text-gray-600">Fabricant:</span>
                            <span className="font-semibold">{projector.manufacturer || 'N/A'}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-gray-600">Modèle:</span>
                            <span className="font-semibold">{projector.model || 'N/A'}</span>
                        </div>
                        <div className="flex justify-between">
                            <span className="text-gray-600">Nom du produit:</span>
                            <span className="font-semibold">{projector.live_info?.product_name || 'N/A'}</span>
                        </div>
                    </div>
                </div>
            </div>

            {/* Live Status */}
            {projector.is_online && (
                <>
                    <div className="bg-blue-50 p-4 rounded-lg mb-6">
                        <h2 className="text-xl font-semibold mb-3 text-gray-800">État en temps réel</h2>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <p className="text-gray-600 text-sm mb-1">Statut d'alimentation</p>
                                {getStatusBadge(projector.live_status?.power)}
                            </div>
                            <div>
                                <p className="text-gray-600 text-sm mb-1">Source d'entrée</p>
                                <span className="font-semibold">{projector.live_status?.input || 'N/A'}</span>
                            </div>
                            <div>
                                <p className="text-gray-600 text-sm mb-1">État du système</p>
                                {getErrorBadge(projector.error_status)}
                            </div>
                        </div>
                    </div>

                    {/* Lamp Status */}
                    {projector.lamp_status && (
                        <div className="bg-yellow-50 p-4 rounded-lg mb-6">
                            <h2 className="text-xl font-semibold mb-3 text-gray-800">État des lampes</h2>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <p className="text-gray-600 text-sm mb-1">Lampe 1 - Heures d'utilisation</p>
                                    <p className="text-2xl font-bold text-yellow-700">
                                        {projector.lamp_status.lamp1_hours || 0} h
                                    </p>
                                </div>
                                {projector.lamp_status.lamp2_hours !== undefined && (
                                    <div>
                                        <p className="text-gray-600 text-sm mb-1">Lampe 2 - Heures d'utilisation</p>
                                        <p className="text-2xl font-bold text-yellow-700">
                                            {projector.lamp_status.lamp2_hours || 0} h
                                        </p>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {/* Error Details */}
                    {projector.error_status && Object.values(projector.error_status).some(e => e !== '0') && (
                        <div className="bg-red-50 p-4 rounded-lg mb-6">
                            <h2 className="text-xl font-semibold mb-3 text-red-800">Détails des erreurs</h2>
                            <div className="space-y-2">
                                {projector.error_status.fan !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Ventilateur:</span>
                                        <span>Erreur détectée</span>
                                    </div>
                                )}
                                {projector.error_status.lamp !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Lampe:</span>
                                        <span>Erreur détectée</span>
                                    </div>
                                )}
                                {projector.error_status.temperature !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Température:</span>
                                        <span>Erreur détectée</span>
                                    </div>
                                )}
                                {projector.error_status.cover !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Couvercle:</span>
                                        <span>Ouvert ou erreur</span>
                                    </div>
                                )}
                                {projector.error_status.filter !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Filtre:</span>
                                        <span>Nécessite un remplacement</span>
                                    </div>
                                )}
                                {projector.error_status.other !== '0' && (
                                    <div className="flex items-center gap-2 text-red-700">
                                        <span className="font-semibold">Autre:</span>
                                        <span>Erreur détectée</span>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {/* Additional Info */}
                    {projector.live_info && (
                        <div className="bg-gray-50 p-4 rounded-lg">
                            <h2 className="text-xl font-semibold mb-3 text-gray-800">Informations complémentaires</h2>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                {projector.live_info.manufacturer_name && (
                                    <div>
                                        <p className="text-gray-600 text-sm">Nom du fabricant</p>
                                        <p className="font-semibold">{projector.live_info.manufacturer_name}</p>
                                    </div>
                                )}
                                {projector.live_info.product_name && (
                                    <div>
                                        <p className="text-gray-600 text-sm">Nom du produit</p>
                                        <p className="font-semibold">{projector.live_info.product_name}</p>
                                    </div>
                                )}
                                {projector.live_info.other_info && (
                                    <div>
                                        <p className="text-gray-600 text-sm">Autres informations</p>
                                        <p className="font-semibold">{projector.live_info.other_info}</p>
                                    </div>
                                )}
                                {projector.live_info.class && (
                                    <div>
                                        <p className="text-gray-600 text-sm">Classe PJLink</p>
                                        <p className="font-semibold">Classe {projector.live_info.class}</p>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </>
            )}

            {/* Offline Message */}
            {!projector.is_online && (
                <div className="bg-gray-100 p-6 rounded-lg text-center">
                    <p className="text-gray-600 text-lg">
                        Le projecteur est actuellement hors ligne ou inaccessible.
                    </p>
                    <p className="text-gray-500 mt-2">
                        Vérifiez la connexion réseau et réessayez.
                    </p>
                </div>
            )}
        </div>
    );
};

export default ProjectorDetails;
