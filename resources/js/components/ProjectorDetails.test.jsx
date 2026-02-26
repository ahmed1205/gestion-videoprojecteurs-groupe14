import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import axios from 'axios';
import MockAdapter from 'axios-mock-adapter';
import ProjectorDetails from '../ProjectorDetails';

const mockAxios = new MockAdapter(axios);

describe('ProjectorDetails Component', () => {
    beforeEach(() => {
        mockAxios.reset();
    });

    const mockProjectorOnline = {
        success: true,
        data: {
            id: 1,
            name: 'Projecteur Salle A101',
            ip_address: '192.168.1.100',
            port: 4352,
            location: 'Salle A101',
            manufacturer: 'Epson',
            model: 'EB-2250U',
            is_active: true,
            created_at: '2026-01-01T10:00:00.000000Z',
            updated_at: '2026-01-01T10:00:00.000000Z',
            is_online: true,
            last_check: '2026-02-26T12:00:00+00:00',
            live_status: {
                power: '1',
                input: '31'
            },
            live_info: {
                manufacturer_name: 'EPSON',
                product_name: 'EB-2250U',
                class: '1'
            },
            lamp_status: {
                lamp1_hours: 1250,
                lamp2_hours: 850
            },
            error_status: {
                fan: '0',
                lamp: '0',
                temperature: '0',
                cover: '0',
                filter: '0',
                other: '0'
            }
        }
    };

    const mockProjectorOffline = {
        success: true,
        data: {
            id: 2,
            name: 'Projecteur Salle B202',
            ip_address: '192.168.1.200',
            port: 4352,
            location: 'Salle B202',
            manufacturer: 'Sony',
            model: 'VPL-FHZ57',
            is_active: true,
            created_at: '2026-01-01T10:00:00.000000Z',
            updated_at: '2026-01-01T10:00:00.000000Z',
            is_online: false,
            last_check: '2026-02-26T12:00:00+00:00',
            live_status: null,
            live_info: null,
            lamp_status: null,
            error_status: null
        }
    };

    test('affiche un loader pendant le chargement', () => {
        mockAxios.onGet('/api/projectors/1').reply(() => {
            return new Promise(() => {}); // Ne se résout jamais pour garder le loading
        });

        render(<ProjectorDetails projectorId={1} />);
        
        // Vérifie la présence de l'animation de chargement
        const loader = document.querySelector('.animate-spin');
        expect(loader).toBeInTheDocument();
    });

    test('affiche les informations détaillées d\'un projecteur en ligne', async () => {
        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('Projecteur Salle A101')).toBeInTheDocument();
        });

        expect(screen.getByText('Salle A101')).toBeInTheDocument();
        expect(screen.getByText('En ligne')).toBeInTheDocument();
        expect(screen.getByText('192.168.1.100')).toBeInTheDocument();
        expect(screen.getByText('Epson')).toBeInTheDocument();
        expect(screen.getByText('EB-2250U')).toBeInTheDocument();
    });

    test('affiche le statut d\'alimentation correct', async () => {
        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('Allumé')).toBeInTheDocument();
        });
    });

    test('affiche les heures d\'utilisation des lampes', async () => {
        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('1250 h')).toBeInTheDocument();
        });

        expect(screen.getByText('850 h')).toBeInTheDocument();
    });

    test('affiche "Aucune erreur" quand il n\'y a pas d\'erreurs', async () => {
        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('Aucune erreur')).toBeInTheDocument();
        });
    });

    test('affiche les erreurs détectées', async () => {
        const projecteurAvecErreurs = {
            ...mockProjectorOnline,
            data: {
                ...mockProjectorOnline.data,
                error_status: {
                    fan: '2',
                    lamp: '1',
                    temperature: '0',
                    cover: '0',
                    filter: '2',
                    other: '0'
                }
            }
        };

        mockAxios.onGet('/api/projectors/1').reply(200, projecteurAvecErreurs);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('Erreurs détectées')).toBeInTheDocument();
        });

        expect(screen.getByText(/Ventilateur:/)).toBeInTheDocument();
        expect(screen.getByText(/Lampe:/)).toBeInTheDocument();
        expect(screen.getByText(/Filtre:/)).toBeInTheDocument();
    });

    test('affiche un message pour projecteur hors ligne', async () => {
        mockAxios.onGet('/api/projectors/2').reply(200, mockProjectorOffline);

        render(<ProjectorDetails projectorId={2} />);

        await waitFor(() => {
            expect(screen.getByText('Projecteur Salle B202')).toBeInTheDocument();
        });

        expect(screen.getByText('Hors ligne')).toBeInTheDocument();
        expect(screen.getByText(/actuellement hors ligne ou inaccessible/)).toBeInTheDocument();
    });

    test('affiche une erreur si la requête échoue', async () => {
        mockAxios.onGet('/api/projectors/1').reply(500, {
            message: 'Erreur serveur'
        });

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText(/Erreur lors du chargement/)).toBeInTheDocument();
        });

        expect(screen.getByText('Réessayer')).toBeInTheDocument();
    });

    test('permet de réessayer après une erreur', async () => {
        mockAxios.onGet('/api/projectors/1').replyOnce(500);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText(/Erreur lors du chargement/)).toBeInTheDocument();
        });

        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        const retryButton = screen.getByText('Réessayer');
        await userEvent.click(retryButton);

        await waitFor(() => {
            expect(screen.getByText('Projecteur Salle A101')).toBeInTheDocument();
        });
    });

    test('le bouton actualiser fonctionne', async () => {
        mockAxios.onGet('/api/projectors/1').reply(200, mockProjectorOnline);

        render(<ProjectorDetails projectorId={1} />);

        await waitFor(() => {
            expect(screen.getByText('Projecteur Salle A101')).toBeInTheDocument();
        });

        // Modifier les données mockées
        const updatedProjector = {
            ...mockProjectorOnline,
            data: {
                ...mockProjectorOnline.data,
                lamp_status: {
                    lamp1_hours: 1300
                }
            }
        };

        mockAxios.onGet('/api/projectors/1').reply(200, updatedProjector);

        const refreshButton = screen.getByText('Actualiser');
        await userEvent.click(refreshButton);

        await waitFor(() => {
            expect(screen.getByText('1300 h')).toBeInTheDocument();
        });
    });

    test('affiche les badges de statut corrects', async () => {
        const scenarios = [
            { power: '0', expected: 'Éteint' },
            { power: '1', expected: 'Allumé' },
            { power: '2', expected: 'En refroidissement' },
            { power: '3', expected: 'En chauffe' },
        ];

        for (const scenario of scenarios) {
            mockAxios.reset();
            const modifiedProjector = {
                ...mockProjectorOnline,
                data: {
                    ...mockProjectorOnline.data,
                    live_status: {
                        power: scenario.power,
                        input: '31'
                    }
                }
            };

            mockAxios.onGet('/api/projectors/1').reply(200, modifiedProjector);

            const { unmount } = render(<ProjectorDetails projectorId={1} />);

            await waitFor(() => {
                expect(screen.getByText(scenario.expected)).toBeInTheDocument();
            });

            unmount();
        }
    });

    test('gère les informations optionnelles manquantes', async () => {
        const projecteurMinimal = {
            success: true,
            data: {
                id: 3,
                name: 'Projecteur Minimal',
                ip_address: '192.168.1.150',
                port: 4352,
                location: null,
                manufacturer: null,
                model: null,
                is_active: true,
                created_at: '2026-01-01T10:00:00.000000Z',
                updated_at: '2026-01-01T10:00:00.000000Z',
                is_online: true,
                last_check: '2026-02-26T12:00:00+00:00',
                live_status: { power: '1', input: '31' },
                live_info: null,
                lamp_status: null,
                error_status: null
            }
        };

        mockAxios.onGet('/api/projectors/3').reply(200, projecteurMinimal);

        render(<ProjectorDetails projectorId={3} />);

        await waitFor(() => {
            expect(screen.getByText('Projecteur Minimal')).toBeInTheDocument();
        });

        expect(screen.getByText('Emplacement non défini')).toBeInTheDocument();
        expect(screen.getAllByText('N/A').length).toBeGreaterThan(0);
    });
});
