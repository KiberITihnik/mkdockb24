<?php

namespace Local\Service\CustomRest;

use Bitrix\Crm\Merger\EntityMergerException;
use Bitrix\Crm\Merger\EntityMergerFactory;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\NotSupportedException;
use Bitrix\Rest\RestException;
use CRestServer;

class CrmEntityCustomMergeBatch
{

    /**
     * @param $query
     * @param $nav
     * @param CRestServer $server
     * @return array
     * @throws ArgumentException
     * @throws NotSupportedException
     * @throws RestException
     * @throws EntityMergerException
     */
    public static function mergeBatch($query, $nav, CRestServer $server): array
    {
        self::checkQuery($query);

        $entityIds = array_map('intval', $query['params']['entityIds']);
        $targetId = array_shift($entityIds);

        $seedIDs = array_filter(
            $entityIds,
            function($entityId) use($targetId)
            {
                return $entityId > 0 && $entityId !== $targetId;
            }
        );

        if(empty($seedIDs)) {
            throw new RestException(
                'Параметр entityIds содержит некорректные элементы.',
                'INVALID_ENTITYIDS',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        $userId = self::getUserId($server);
        $entityMerger = EntityMergerFactory::create($query['params']['entityTypeId'], $userId);
        $entityMerger->mergeBatch($seedIDs, $targetId);

        return [
            'STATUS' => 'SUCCESS',
            'ENTITY_IDS' => $seedIDs
        ];
    }

    /**
     * Проверяет параметры запроса.
     * @param array $query
     * @return void
     * @throws RestException
     */
    private static function checkQuery(array $query): void
    {
        if (!isset($query['params'])) {
            throw new RestException(
                'Параметр params является обязательным.',
                'PARAMS_REQUIRED',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        if (!isset($query['params']['entityTypeId'])) {
            throw new RestException(
                'Параметр entityTypeId является обязательным.',
                'ENTITYTYPEID_REQUIRED',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }

        if (isset($query['params']['entityIds'])) {
            if (!empty($query['params']['entityIds'])) {
                if (!is_array($query['params']['entityIds'])) {
                    throw new RestException(
                        'Параметр entityIds может содержать только массив.',
                        'INVALID_ENTITYIDS',
                        CRestServer::STATUS_WRONG_REQUEST
                    );
                }
            } else {
                throw new RestException(
                    'Значение параметра entityIds не может быть пустым.',
                    'EMPTY_ENTITYIDS',
                    CRestServer::STATUS_WRONG_REQUEST
                );
            }
        } else {
            throw new RestException(
                'Параметр entityIds является обязательным.',
                'ENTITYIDS_REQUIRED',
                CRestServer::STATUS_WRONG_REQUEST
            );
        }
    }

    /**
     * @param CRestServer $server
     * @return int
     * @throws RestException
     */
    private static function getUserId(CRestServer $server): int
    {
        $authData = $server->getAuthData();
        if (empty($authData['user_id'])) {
            throw new RestException(
                'Не удалось получить "user_id".',
                'EMPTY_USER_ID',
                CRestServer::STATUS_INTERNAL
            );
        }
        return $authData['user_id'];
    }
}